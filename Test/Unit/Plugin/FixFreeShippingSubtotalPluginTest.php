<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Plugin;

use LokiCheckout\Core\Component\Checkout\Shipping\ShippingMethods\ShippingMethodsRepository;
use LokiCheckout\Core\Plugin\FixFreeShippingSubtotalPlugin;
use LokiCheckout\Core\ViewModel\CheckoutState;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Quote\Api\Data\ShippingMethodInterface;
use Magento\Quote\Model\Quote;
use Magento\Sales\Model\Order\Total;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class FixFreeShippingSubtotalPluginTest extends TestCase
{
    public function testQuoteLookupHappensOnceForMultipleFreeShippingMethods(): void
    {
        $quote = $this->createQuote(20.0, ['tax' => 5.0]);
        $quote->expects(self::once())->method('getTotals');
        $checkoutState = $this->createMock(CheckoutState::class);
        $checkoutState->expects(self::once())->method('getQuote')->willReturn($quote);

        $methods = [
            'freeshipping_a' => $this->createMethod('freeshipping'),
            'freeshipping_b' => $this->createMethod('freeshipping'),
            'flatrate_flatrate' => $this->createMethod('flatrate'),
        ];

        $result = $this->createPlugin($checkoutState, 100, true)->afterGetShippingMethods($this->createRepository(), $methods);

        self::assertSame(['flatrate_flatrate'], array_keys($result));
    }

    public function testQuoteIsNotLoadedWithoutFreeShippingMethod(): void
    {
        $checkoutState = $this->createMock(CheckoutState::class);
        $checkoutState->expects(self::never())->method('getQuote');
        $methods = ['flatrate_flatrate' => $this->createMethod('flatrate')];

        $result = $this->createPlugin($checkoutState, 100, false)->afterGetShippingMethods($this->createRepository(), $methods);

        self::assertSame($methods, $result);
    }

    public function testQuoteIsNotLoadedWithoutNumericThreshold(): void
    {
        $checkoutState = $this->createMock(CheckoutState::class);
        $checkoutState->expects(self::never())->method('getQuote');
        $methods = ['freeshipping_freeshipping' => $this->createMethod('freeshipping')];

        $result = $this->createPlugin($checkoutState, null, false)->afterGetShippingMethods($this->createRepository(), $methods);

        self::assertSame($methods, $result);
    }

    public function testTotalsAreNotReadWithoutTaxIncluded(): void
    {
        $quote = $this->createQuote(100.0, ['tax' => 50.0]);
        $quote->expects(self::never())->method('getTotals');
        $checkoutState = $this->createMock(CheckoutState::class);
        $checkoutState->method('getQuote')->willReturn($quote);
        $methods = ['freeshipping_freeshipping' => $this->createMethod('freeshipping')];

        $result = $this->createPlugin($checkoutState, 100, false)->afterGetShippingMethods($this->createRepository(), $methods);

        self::assertSame($methods, $result);
    }

    public function testTaxIsAddedToTheSubtotalWhenIncluded(): void
    {
        $methods = ['freeshipping_freeshipping' => $this->createMethod('freeshipping')];

        $below = $this->createCheckoutState(95.0, ['tax' => 4.0]);
        self::assertSame(
            [],
            $this->createPlugin($below, 100, true)->afterGetShippingMethods($this->createRepository(), $methods)
        );

        $reached = $this->createCheckoutState(95.0, ['tax' => 5.0]);
        self::assertSame(
            $methods,
            $this->createPlugin($reached, 100, true)->afterGetShippingMethods($this->createRepository(), $methods)
        );
    }

    public function testTaxTotalObjectIsAddedToTheSubtotalWhenIncluded(): void
    {
        $tax = $this->getMockBuilder(Total::class)
            ->disableOriginalConstructor()
            ->addMethods(['getValue'])
            ->getMock();
        $tax->method('getValue')->willReturn(10.0);
        $methods = ['freeshipping_freeshipping' => $this->createMethod('freeshipping')];

        $result = $this->createPlugin($this->createCheckoutState(90.0, ['tax' => $tax]), 100, true)
            ->afterGetShippingMethods($this->createRepository(), $methods);

        self::assertSame($methods, $result);
    }

    public function testSubtotalEqualToThresholdKeepsFreeShipping(): void
    {
        $methods = ['freeshipping_freeshipping' => $this->createMethod('freeshipping')];

        $result = $this->createPlugin($this->createCheckoutState(100.0, []), 100, true)
            ->afterGetShippingMethods($this->createRepository(), $methods);

        self::assertSame($methods, $result);
    }

    private function createPlugin(
        CheckoutState $checkoutState,
        int|float|string|null $threshold,
        bool $taxIncluding
    ): FixFreeShippingSubtotalPlugin {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnCallback(
            static fn (string $path) => match ($path) {
                'carriers/freeshipping/free_shipping_subtotal' => $threshold,
                'carriers/freeshipping/tax_including' => $taxIncluding ? '1' : '0',
                default => null,
            }
        );

        return new FixFreeShippingSubtotalPlugin($scopeConfig, $checkoutState);
    }

    private function createCheckoutState(float $subtotal, array $totals): CheckoutState
    {
        $checkoutState = $this->createMock(CheckoutState::class);
        $checkoutState->method('getQuote')->willReturn($this->createQuote($subtotal, $totals));

        return $checkoutState;
    }

    private function createQuote(float $subtotal, array $totals): Quote&MockObject
    {
        $quote = $this->getMockBuilder(Quote::class)
            ->disableOriginalConstructor()
            ->addMethods(['getSubtotal'])
            ->onlyMethods(['getTotals'])
            ->getMock();
        $quote->method('getSubtotal')->willReturn($subtotal);
        $quote->method('getTotals')->willReturn($totals);

        return $quote;
    }

    private function createMethod(string $methodCode): ShippingMethodInterface
    {
        $method = $this->createMock(ShippingMethodInterface::class);
        $method->method('getMethodCode')->willReturn($methodCode);

        return $method;
    }

    private function createRepository(): ShippingMethodsRepository
    {
        return $this->createMock(ShippingMethodsRepository::class);
    }
}
