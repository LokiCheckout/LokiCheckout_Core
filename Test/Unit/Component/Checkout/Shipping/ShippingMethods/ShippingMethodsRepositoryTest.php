<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Component\Checkout\Shipping\ShippingMethods;

use LokiCheckout\Core\Component\Checkout\Shipping\ShippingMethods\ShippingMethodsContext;
use LokiCheckout\Core\Component\Checkout\Shipping\ShippingMethods\ShippingMethodsRepository;
use LokiCheckout\Core\Util\Checkout\UpdateShippingMethod;
use LokiCheckout\Core\ViewModel\CheckoutState;
use Loki\Components\Messages\GlobalMessageRegistry;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\StateException;
use Magento\Quote\Api\Data\ShippingMethodInterface;
use Magento\Quote\Api\ShippingMethodManagementInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class ShippingMethodsRepositoryTest extends TestCase
{
    private Quote&MockObject $quote;
    private Address&MockObject $address;
    private ShippingMethodManagementInterface&MockObject $management;
    private GlobalMessageRegistry&MockObject $messageRegistry;
    private ShippingMethodsRepository $repository;
    private bool $virtual = false;
    private int $itemsCount = 1;
    private string $quoteId = '10';
    private string $country = 'NL';
    private string $postcode = '1234AB';
    private float $shippingAmount = 5.0;

    protected function setUp(): void
    {
        $this->address = $this->getMockBuilder(Address::class)
            ->disableOriginalConstructor()
            ->addMethods(['getBaseShippingAmount', 'setCollectShippingRates'])
            ->onlyMethods(['getCountryId', 'getPostcode'])
            ->getMock();
        $this->address->method('getCountryId')->willReturnCallback(fn () => $this->country);
        $this->address->method('getPostcode')->willReturnCallback(fn () => $this->postcode);
        $this->address->method('getBaseShippingAmount')->willReturnCallback(fn () => $this->shippingAmount);

        $this->quote = $this->getMockBuilder(Quote::class)
            ->disableOriginalConstructor()
            ->addMethods(['setTotalsCollectedFlag'])
            ->onlyMethods(['getId', 'getItemsCount', 'isVirtual', 'getShippingAddress', 'collectTotals'])
            ->getMock();
        $this->quote->method('getId')->willReturnCallback(fn () => $this->quoteId);
        $this->quote->method('getItemsCount')->willReturnCallback(fn () => $this->itemsCount);
        $this->quote->method('isVirtual')->willReturnCallback(fn () => $this->virtual);
        $this->quote->method('getShippingAddress')->willReturn($this->address);

        $this->management = $this->createMock(ShippingMethodManagementInterface::class);
        $this->messageRegistry = $this->createMock(GlobalMessageRegistry::class);
        $this->repository = $this->createRepository();
    }

    public function testNonEmptyResultIsCached(): void
    {
        $this->management->expects(self::once())->method('getList')->willReturn([$this->createMethod('flat', 'rate')]);
        $this->quote->expects(self::once())->method('collectTotals');

        self::assertSame(['flat_rate'], array_keys($this->repository->getShippingMethods()));
        self::assertSame(['flat_rate'], array_keys($this->repository->getShippingMethods()));
    }

    public function testResultWithoutRatesIsCached(): void
    {
        $this->management->expects(self::once())->method('getList')->willReturn([]);
        $this->quote->expects(self::once())->method('collectTotals');

        self::assertSame([], $this->repository->getShippingMethods());
        self::assertSame([], $this->repository->getShippingMethods());
    }

    public function testKeepsMultipleUnavailableRatesFromTheSameCarrier(): void
    {
        $standard = $this->createMethod('flat', 'standard');
        $firstError = $this->createStub(ShippingMethodInterface::class);
        $firstError->method('getCarrierCode')->willReturn('flat');
        $firstError->method('getAvailable')->willReturn(false);
        $firstError->method('getErrorMessage')->willReturn('Express is unavailable');
        $secondError = $this->createStub(ShippingMethodInterface::class);
        $secondError->method('getCarrierCode')->willReturn('flat');
        $secondError->method('getAvailable')->willReturn(false);
        $secondError->method('getErrorMessage')->willReturn('Economy is unavailable');

        $this->management->method('getList')->willReturn([$firstError, $standard, $secondError]);
        $methods = $this->repository->getShippingMethods();

        self::assertSame(
            ['Express is unavailable', 'Economy is unavailable'],
            array_values(array_filter(array_map(static fn ($method) => $method->getErrorMessage(), $methods)))
        );
        self::assertSame($standard, $methods['flat_standard']);
    }

    public function testAnUnavailableRateDoesNotClaimTheSelectableRateKey(): void
    {
        $standard = $this->createMethod('flat', 'standard');
        $error = $this->createStub(ShippingMethodInterface::class);
        $error->method('getCarrierCode')->willReturn('flat');
        $error->method('getMethodCode')->willReturn('standard');
        $error->method('getAvailable')->willReturn(false);
        $this->management->method('getList')->willReturn([$error, $standard], [$standard, $error]);

        $methods = $this->repository->getShippingMethods();
        self::assertSame([$error, $standard], array_values($methods));
        self::assertSame($standard, $methods['flat_standard']);

        $this->postcode = '90210';
        $methods = $this->repository->getShippingMethods();
        self::assertSame([$standard, $error], array_values($methods));
        self::assertSame($standard, $methods['flat_standard']);
    }

    public function testVirtualQuoteIsCached(): void
    {
        $this->virtual = true;
        $this->management->expects(self::never())->method('getList');
        $this->quote->expects(self::never())->method('collectTotals');
        $this->address->expects(self::never())->method('setCollectShippingRates');

        self::assertSame([], $this->repository->getShippingMethods());
        self::assertSame([], $this->repository->getShippingMethods());
    }

    public function testQuoteWithoutItemsIsNotCollected(): void
    {
        $this->itemsCount = 0;
        $this->management->expects(self::never())->method('getList');
        $this->quote->expects(self::never())->method('collectTotals');

        self::assertSame([], $this->repository->getShippingMethods());
        self::assertSame([], $this->repository->getShippingMethods());
    }

    public function testQuoteWithoutCountryIsNotCollected(): void
    {
        $this->country = '';
        $this->management->expects(self::never())->method('getList');
        $this->quote->expects(self::never())->method('collectTotals');

        self::assertSame([], $this->repository->getShippingMethods());
        self::assertSame([], $this->repository->getShippingMethods());
    }

    public function testFailureIsReportedOnceAndCached(): void
    {
        $this->management->expects(self::once())->method('getList')
            ->willThrowException(new StateException(__('The shipping address is missing.')));
        $this->messageRegistry->expects(self::once())->method('addError')
            ->with('The shipping address is missing.');

        self::assertSame([], $this->repository->getShippingMethods());
        self::assertSame([], $this->repository->getShippingMethods());
    }

    public function testCacheIsDroppedWhenTheAddressOrCartChanges(): void
    {
        $this->management->expects(self::exactly(5))->method('getList')->willReturn([]);

        $this->repository->getShippingMethods();
        $this->country = 'BE';
        $this->repository->getShippingMethods();
        $this->postcode = '1000';
        $this->repository->getShippingMethods();
        $this->itemsCount = 2;
        $this->repository->getShippingMethods();
        $this->quoteId = '11';
        $this->repository->getShippingMethods();
        $this->repository->getShippingMethods();
    }

    public function testEmptyResultIsRecomputedOnceTheCartGetsItems(): void
    {
        $this->itemsCount = 0;
        $this->management->expects(self::once())->method('getList')->willReturn([$this->createMethod('flat', 'rate')]);

        self::assertSame([], $this->repository->getShippingMethods());
        $this->itemsCount = 1;
        self::assertSame(['flat_rate'], array_keys($this->repository->getShippingMethods()));
    }

    public function testTotalsAreCollectedAgainWhenRequestingRatesChangesTheShippingAmount(): void
    {
        $this->management->method('getList')->willReturnCallback(function (): array {
            $this->shippingAmount = 3.0;

            return [$this->createMethod('flat', 'rate')];
        });
        $this->quote->expects(self::once())->method('setTotalsCollectedFlag')->with(false);
        $this->quote->expects(self::exactly(2))->method('collectTotals');

        $this->repository->getShippingMethods();
    }

    public function testTotalsAreCollectedOnceWhenTheShippingAmountIsUnchanged(): void
    {
        $this->management->method('getList')->willReturn([$this->createMethod('flat', 'rate')]);
        $this->quote->expects(self::never())->method('setTotalsCollectedFlag');
        $this->quote->expects(self::once())->method('collectTotals');

        $this->repository->getShippingMethods();
    }

    private function createRepository(): ShippingMethodsRepository
    {
        $checkoutState = $this->createMock(CheckoutState::class);
        $checkoutState->method('getQuote')->willReturn($this->quote);

        $context = $this->createMock(ShippingMethodsContext::class);
        $context->method('getCheckoutState')->willReturn($checkoutState);
        $context->method('getShippingMethodManagement')->willReturn($this->management);

        return new class(
            $this->createMock(UpdateShippingMethod::class),
            $this->createMock(ManagerInterface::class),
            $context,
            $this->messageRegistry
        ) extends ShippingMethodsRepository {
            public function __construct(
                UpdateShippingMethod $updateShippingMethod,
                ManagerInterface $eventManager,
                private readonly ShippingMethodsContext $shippingMethodsContext,
                private readonly GlobalMessageRegistry $messageRegistry
            ) {
                parent::__construct($updateShippingMethod, $eventManager);
            }

            protected function getContext(): ShippingMethodsContext
            {
                return $this->shippingMethodsContext;
            }

            public function getGlobalMessageRegistry(): GlobalMessageRegistry
            {
                return $this->messageRegistry;
            }
        };
    }

    private function createMethod(string $carrier, string $method): ShippingMethodInterface
    {
        $shippingMethod = $this->createMock(ShippingMethodInterface::class);
        $shippingMethod->method('getCarrierCode')->willReturn($carrier);
        $shippingMethod->method('getMethodCode')->willReturn($method);

        return $shippingMethod;
    }
}
