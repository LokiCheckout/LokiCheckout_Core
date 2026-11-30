<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Plugin;

use LokiCheckout\Core\Component\Checkout\Sidebar\Preview\ShippingDetails\ShippingDetailsViewModel;
use LokiCheckout\Core\Plugin\ReplaceAddressLabelWhenLocationPlugin;
use LokiCheckout\Core\Shipment\ShippingAddressResolverInterface;
use LokiCheckout\Core\Shipment\ShippingAddressResolverListing;
use Magento\Quote\Api\Data\AddressInterface;
use Magento\Quote\Model\Quote\Address;
use PHPUnit\Framework\TestCase;

final class ReplaceAddressLabelWhenLocationPluginTest extends TestCase
{
    public function testUsesTheConfiguredLabelWhenAResolverFindsAPickupAddress(): void
    {
        $declined = $this->createMock(ShippingAddressResolverInterface::class);
        $declined->expects($this->once())->method('resolve')->willReturn(null);
        $matched = $this->createMock(ShippingAddressResolverInterface::class);
        $matched->expects($this->once())->method('resolve')->willReturn($this->createMock(Address::class));
        $unused = $this->createMock(ShippingAddressResolverInterface::class);
        $unused->expects($this->never())->method('resolve');
        $listing = new ShippingAddressResolverListing([$declined, $matched, $unused]);
        $subject = $this->createMock(ShippingDetailsViewModel::class);

        self::assertSame(
            'Collection Point',
            (new ReplaceAddressLabelWhenLocationPlugin($listing, 'Collection Point'))
                ->afterGetAddressLabel($subject, 'Shipping Address')
        );
    }

    public function testPreservesTheOriginalLabelWhenNoPickupAddressIsFound(): void
    {
        $resolver = $this->createMock(ShippingAddressResolverInterface::class);
        $resolver->method('resolve')->willReturn(null);
        $plugin = new ReplaceAddressLabelWhenLocationPlugin(new ShippingAddressResolverListing([$resolver]));
        $subject = $this->createMock(ShippingDetailsViewModel::class);

        self::assertSame('Shipping Address', $plugin->afterGetAddressLabel($subject, 'Shipping Address'));
        self::assertNull($plugin->afterGetAddressLabel($subject, null));
    }

    public function testUsesTheConfiguredLabelForAnyAddressInterfaceImplementation(): void
    {
        $resolver = $this->createMock(ShippingAddressResolverInterface::class);
        $resolver->expects($this->once())->method('resolve')
            ->willReturn($this->createMock(AddressInterface::class));
        $plugin = new ReplaceAddressLabelWhenLocationPlugin(
            new ShippingAddressResolverListing([$resolver]),
            'Collection Point'
        );
        $subject = $this->createMock(ShippingDetailsViewModel::class);

        self::assertSame('Collection Point', $plugin->afterGetAddressLabel($subject, 'Shipping Address'));
    }
}
