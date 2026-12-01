<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Component\Checkout\Billing\PaymentMethods;

use LokiCheckout\Core\Component\Checkout\Billing\PaymentMethods\PaymentMethodsContext;
use LokiCheckout\Core\Component\Checkout\Billing\PaymentMethods\PaymentMethodsRepository;
use LokiCheckout\Core\Config\Config as ModuleConfig;
use Loki\Components\Component\ComponentContextInterface;
use Magento\Checkout\Api\PaymentSavingRateLimiterInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Payment\Model\Checks\ZeroTotal;
use Magento\Payment\Model\MethodInterface;
use Magento\Quote\Api\Data\PaymentInterfaceFactory;
use Magento\Quote\Api\PaymentMethodManagementInterface;
use Magento\Quote\Model\Quote;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PaymentMethodsRepositoryTest extends TestCase
{
    #[DataProvider('getDefaultPaymentCases')]
    public function testGetDefaultPayment(
        float $grandTotal,
        array $methodCodes,
        bool $selectDefault,
        string $expected
    ): void {
        $quote = $this->createQuote();
        $quote->method('getBaseGrandTotal')->willReturn($grandTotal);

        $repository = $this->createRepository($quote, $methodCodes, $selectDefault);

        $this->assertSame($expected, $repository->getDefaultPayment());
    }

    public function testDefaultPaymentIsRecalculatedWhenGrandTotalChanges(): void
    {
        $grandTotal = 0.0;
        $quote = $this->createQuote();
        $quote->method('getBaseGrandTotal')->willReturnCallback(function () use (&$grandTotal) {
            return $grandTotal;
        });

        $repository = $this->createRepository($quote, ['free'], true);
        $this->assertSame('free', $repository->getDefaultPayment());

        $grandTotal = 10.0;
        $repository->methods = $this->createMethods(['checkmo']);
        $this->assertSame('checkmo', $repository->getDefaultPayment());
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

    private function createQuote(): Quote
    {
        return $this->getMockBuilder(Quote::class)
            ->disableOriginalConstructor()
            ->addMethods(['getBaseGrandTotal'])
            ->getMock();
    }

    private function createMethods(array $methodCodes): array
    {
        return array_map(function (string $code) {
            $method = $this->createMock(MethodInterface::class);
            $method->method('getCode')->willReturn($code);

            return $method;
        }, $methodCodes);
    }

    private function createRepository(Quote $quote, array $methodCodes, bool $selectDefault): PaymentMethodsRepository
    {
        $methods = $this->createMethods($methodCodes);

        $moduleConfig = $this->createMock(ModuleConfig::class);
        $moduleConfig->method('selectDefaultPaymentMethod')->willReturn($selectDefault);

        $context = $this->createMock(PaymentMethodsContext::class);
        $context->method('getModuleConfig')->willReturn($moduleConfig);

        $repository = new class(
            $this->createMock(PaymentMethodManagementInterface::class),
            $this->createMock(PaymentInterfaceFactory::class),
            $this->createMock(ManagerInterface::class),
            $this->createMock(PaymentSavingRateLimiterInterface::class),
            new ZeroTotal()
        ) extends PaymentMethodsRepository {
            public Quote $quote;

            public array $methods = [];

            public PaymentMethodsContext $context;

            public function getPaymentMethods(): array
            {
                return $this->methods;
            }

            protected function getQuote(): Quote
            {
                return $this->quote;
            }

            protected function getContext(): ComponentContextInterface
            {
                return $this->context;
            }
        };

        $repository->quote = $quote;
        $repository->methods = $methods;
        $repository->context = $context;

        return $repository;
    }
}
