<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Plugin;

use LokiCheckout\Core\Component\Checkout\Billing\ShippingAsBilling\ShippingAsBillingViewModel;
use LokiCheckout\Core\Plugin\HideSameAsBillingForLocationPlugin;
use LokiCheckout\Core\Shipment\ShippingAddressResolverListing;
use PHPUnit\Framework\TestCase;

final class HideSameAsBillingForLocationPluginTest extends TestCase
{
    public function testPickupHidesTheSameAddressChoice(): void
    {
        $listing = $this->createMock(ShippingAddressResolverListing::class);
        $listing->expects($this->once())->method('resolves')->willReturn(true);
        $subject = $this->createMock(ShippingAsBillingViewModel::class);

        self::assertFalse((new HideSameAsBillingForLocationPlugin($listing))->afterIsAllowRendering($subject, true));
    }

    public function testWithoutPickupTheOriginalVisibilityIsPreserved(): void
    {
        $plugin = new HideSameAsBillingForLocationPlugin(new ShippingAddressResolverListing());
        $subject = $this->createMock(ShippingAsBillingViewModel::class);

        self::assertTrue($plugin->afterIsAllowRendering($subject, true));
        self::assertFalse($plugin->afterIsAllowRendering($subject, false));
    }
}
