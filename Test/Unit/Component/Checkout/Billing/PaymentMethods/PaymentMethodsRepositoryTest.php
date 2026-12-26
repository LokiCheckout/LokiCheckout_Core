<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Component\Checkout\Billing\PaymentMethods;

use LokiCheckout\Core\Component\Checkout\Billing\PaymentMethods\PaymentMethodsContext;
use LokiCheckout\Core\Component\Checkout\Billing\PaymentMethods\PaymentMethodsRepository;
use LokiCheckout\Core\Config\Config as ModuleConfig;
use LokiCheckout\Core\ViewModel\CheckoutState;
use Magento\Checkout\Api\PaymentSavingRateLimiterInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Payment\Model\Checks\ZeroTotal;
use Magento\Payment\Model\MethodInterface;
use Magento\Quote\Api\Data\PaymentInterface;
use Magento\Quote\Api\Data\PaymentInterfaceFactory;
use Magento\Quote\Api\PaymentMethodManagementInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Payment;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class PaymentMethodsRepositoryTest extends TestCase
{
    private PaymentMethodManagementInterface&MockObject $paymentMethodManagement;

    private CheckoutState&MockObject $checkoutState;

    private PaymentInterfaceFactory&MockObject $paymentFactory;

    protected function setUp(): void
    {
        $this->paymentMethodManagement = $this->createMock(PaymentMethodManagementInterface::class);
        $this->checkoutState = $this->createMock(CheckoutState::class);
        $this->paymentFactory = $this->createMock(PaymentInterfaceFactory::class);
    }

    #[DataProvider('getDefaultPaymentCases')]
    public function testGetDefaultPayment(
        float $grandTotal,
        array $methodCodes,
        bool $selectDefault,
        string $expected
    ): void {
        $quote = $this->createQuote($grandTotal);
        $this->paymentMethodManagement->method('getList')->willReturn($this->createMethods($methodCodes));

        $repository = $this->createRepository($quote, $selectDefault);

        $this->assertSame($expected, $repository->getDefaultPayment());
    }

    public function testDefaultPaymentIsRecalculatedWhenGrandTotalChanges(): void
    {
        $quote = $this->createQuote(0.0);
        $this->paymentMethodManagement->expects($this->exactly(2))->method('getList')
            ->willReturn($this->createMethods(['free']), $this->createMethods(['checkmo']));

        $repository = $this->createRepository($quote, true);
        $this->assertSame('free', $repository->getDefaultPayment());

        $quote->setData('base_grand_total', 10.0);
        $this->assertSame('checkmo', $repository->getDefaultPayment());
    }

    public function testDefaultPaymentAndListShareTheSameLookup(): void
    {
        $methods = $this->createMethods(['free', 'checkmo']);
        $this->paymentMethodManagement->expects($this->once())->method('getList')->with(1)->willReturn($methods);
        $repository = $this->createRepository($this->createQuote(0.0), true);

        $this->assertSame('free', $repository->getDefaultPayment());
        $this->assertSame([$methods[0]], $repository->getPaymentMethods());
    }

    public function testEmptyPaymentMethodListIsCached(): void
    {
        $this->paymentMethodManagement->expects($this->once())->method('getList')->willReturn([]);
        $repository = $this->createRepository($this->createQuote(), true);

        $this->assertSame([], $repository->getPaymentMethods());
        $this->assertSame('', $repository->getDefaultPayment());
    }

    #[DataProvider('quoteChanges')]
    public function testQuoteChangesRefreshThePaymentMethodsAndDefault(string $field, int|float $value): void
    {
        $quote = $this->createQuote();
        $updatedMethods = $this->createMethods(['banktransfer']);
        $this->paymentMethodManagement->expects($this->exactly(2))->method('getList')
            ->willReturn($this->createMethods(['checkmo']), $updatedMethods);
        $repository = $this->createRepository($quote, true);

        $this->assertSame('checkmo', $repository->getDefaultPayment());

        $quote->setData($field, $value);
        $this->assertSame('banktransfer', $repository->getDefaultPayment());
        $this->assertSame($updatedMethods, $repository->getPaymentMethods());
    }

    public static function quoteChanges(): array
    {
        return [
            'grand total' => ['grand_total', 20.0],
            'quote ID' => ['entity_id', 2],
        ];
    }

    public function testSavingPaymentMethodRefreshesThePaymentMethodsAndDefault(): void
    {
        $quote = $this->createQuote();
        $methods = $this->createMethods(['checkmo', 'banktransfer']);
        $updatedMethods = [$methods[1]];
        $this->paymentMethodManagement->expects($this->exactly(2))->method('getList')
            ->willReturn($methods, $updatedMethods);
        $payment = $this->createMock(PaymentInterface::class);
        $payment->expects($this->once())->method('setMethod')->with('banktransfer');
        $this->paymentFactory->method('create')->willReturn($payment);
        $this->paymentMethodManagement->expects($this->once())->method('set')->with(1, $payment);
        $repository = $this->createRepository($quote, true);

        $this->assertSame('checkmo', $repository->getDefaultPayment());
        $repository->saveValue('banktransfer');

        $this->assertSame('banktransfer', $repository->getDefaultPayment());
        $this->assertSame($updatedMethods, $repository->getPaymentMethods());
    }

    public function testClearingPaymentMethodRefreshesTheList(): void
    {
        $quote = $this->createQuote();
        $updatedMethods = $this->createMethods(['banktransfer']);
        $this->paymentMethodManagement->expects($this->exactly(2))->method('getList')
            ->willReturn($this->createMethods(['checkmo']), $updatedMethods);
        $this->checkoutState->expects($this->once())->method('saveQuote')->with($quote);
        $repository = $this->createRepository($quote, false);

        $this->assertSame('', $repository->getDefaultPayment());
        $repository->saveValue('');

        $this->assertSame($updatedMethods, $repository->getPaymentMethods());
        $this->assertSame($updatedMethods, $repository->getPaymentMethods());
    }

    public static function getDefaultPaymentCases(): array
    {
        return [
            'zero total with free method' => [0.0, ['free'], false, 'free'],
            'zero total with free method and select default' => [0.0, ['free'], true, 'free'],
            'zero total without free method' => [0.0, ['checkmo', 'banktransfer'], false, ''],
            'zero total without free method and select default' => [0.0, ['checkmo', 'banktransfer'], true, ''],
            'paid total without select default' => [10.0, ['checkmo', 'banktransfer'], false, ''],
            'paid total with select default' => [10.0, ['checkmo', 'banktransfer'], true, 'checkmo'],
            'no methods' => [10.0, [], true, ''],
        ];
    }

    private function createQuote(float $grandTotal = 10.0): Quote
    {
        $quote = $this->createPartialMock(Quote::class, ['getPayment']);
        $quote->setIdFieldName('entity_id');
        $quote->setData([
            'entity_id' => 1,
            'base_grand_total' => $grandTotal,
            'grand_total' => $grandTotal,
        ]);
        $quote->method('getPayment')->willReturn($this->createMock(Payment::class));

        return $quote;
    }

    private function createMethods(array $methodCodes): array
    {
        return array_map(function (string $code) {
            $method = $this->createMock(MethodInterface::class);
            $method->method('getCode')->willReturn($code);
            $method->method('isAvailable')->willReturn(true);

            return $method;
        }, $methodCodes);
    }

    private function createRepository(Quote $quote, bool $selectDefault): PaymentMethodsRepository
    {
        $moduleConfig = $this->createMock(ModuleConfig::class);
        $moduleConfig->method('selectDefaultPaymentMethod')->willReturn($selectDefault);

        $context = $this->createMock(PaymentMethodsContext::class);
        $context->method('getModuleConfig')->willReturn($moduleConfig);
        $context->method('getCheckoutState')->willReturn($this->checkoutState);
        $context->method('getPaymentMethodManagement')->willReturn($this->paymentMethodManagement);
        $this->checkoutState->method('getQuote')->willReturn($quote);

        $repository = $this->getMockBuilder(PaymentMethodsRepository::class)
            ->setConstructorArgs([
                $this->paymentMethodManagement,
                $this->paymentFactory,
                $this->createMock(ManagerInterface::class),
                $this->createMock(PaymentSavingRateLimiterInterface::class),
                new ZeroTotal(),
            ])
            ->onlyMethods(['getContext'])
            ->getMock();
        $repository->method('getContext')->willReturn($context);

        return $repository;
    }
}
