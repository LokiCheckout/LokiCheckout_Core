<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Plugin;

use LokiCheckout\Core\Component\Checkout\Address\AddressFormViewModel;
use LokiCheckout\Core\Plugin\DisableAddressFormWhenLocationPlugin;
use LokiCheckout\Core\Shipment\ShippingAddressResolverListing;
use Magento\Framework\View\Element\Template;
use PHPUnit\Framework\TestCase;

final class DisableAddressFormWhenLocationPluginTest extends TestCase
{
    public function testPickupShowsTheShippingAddressPreviewOnlyInCardLayout(): void
    {
        $listing = $this->createMock(ShippingAddressResolverListing::class);
        $listing->method('resolves')->willReturn(true);
        $block = $this->getMockBuilder(Template::class)->disableOriginalConstructor()->onlyMethods([])->getMock();
        $subject = $this->createMock(AddressFormViewModel::class);
        $subject->method('isShippingAddressComponent')->willReturn(true);
        $subject->method('getBlock')->willReturn($block);
        $plugin = new DisableAddressFormWhenLocationPlugin($listing);

        $block->setData('card_layout', true);
        self::assertTrue($plugin->afterShowView($subject, false));

        $block->setData('card_layout', false);
        self::assertFalse($plugin->afterShowView($subject, false));
    }

    public function testBillingViewIsNotChangedOrCheckedForPickup(): void
    {
        $listing = $this->createMock(ShippingAddressResolverListing::class);
        $listing->expects($this->never())->method('resolves');
        $subject = $this->createMock(AddressFormViewModel::class);
        $subject->method('isShippingAddressComponent')->willReturn(false);
        $subject->expects($this->never())->method('getBlock');

        self::assertFalse((new DisableAddressFormWhenLocationPlugin($listing))->afterShowView($subject, false));
    }

    public function testShippingViewIsNotChangedWithoutPickup(): void
    {
        $subject = $this->createMock(AddressFormViewModel::class);
        $subject->method('isShippingAddressComponent')->willReturn(true);
        $subject->expects($this->never())->method('getBlock');
        $plugin = new DisableAddressFormWhenLocationPlugin(new ShippingAddressResolverListing());

        self::assertFalse($plugin->afterShowView($subject, false));
    }
}
