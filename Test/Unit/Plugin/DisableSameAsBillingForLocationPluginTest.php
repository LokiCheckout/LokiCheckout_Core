<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Plugin;

use LokiCheckout\Core\Plugin\DisableSameAsBillingForLocationPlugin;
use LokiCheckout\Core\Shipment\ShippingAddressResolverListing;
use LokiCheckout\Core\Util\SameAddressService;
use PHPUnit\Framework\TestCase;

final class DisableSameAsBillingForLocationPluginTest extends TestCase
{
    public function testPickupForcesDifferentAddresses(): void
    {
        $listing = $this->createMock(ShippingAddressResolverListing::class);
        $listing->expects($this->once())->method('resolves')->willReturn(true);
        $subject = $this->createMock(SameAddressService::class);

        self::assertFalse((new DisableSameAsBillingForLocationPlugin($listing))->afterIsSame($subject, true));
    }

    public function testWithoutPickupTheSameAddressChoiceIsPreserved(): void
    {
        $plugin = new DisableSameAsBillingForLocationPlugin(new ShippingAddressResolverListing());
        $subject = $this->createMock(SameAddressService::class);

        self::assertTrue($plugin->afterIsSame($subject, true));
        self::assertFalse($plugin->afterIsSame($subject, false));
    }
}
