<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Shipment;

use LokiCheckout\Core\Shipment\ShippingAddressResolverInterface;
use LokiCheckout\Core\Shipment\ShippingAddressResolverListing;
use Magento\Quote\Api\Data\AddressInterface;
use Magento\Quote\Model\Quote\Address;
use PHPUnit\Framework\TestCase;

final class ShippingAddressResolverListingTest extends TestCase
{
    public function testEmptyListingDoesNotResolveAnAddress(): void
    {
        $listing = new ShippingAddressResolverListing();

        self::assertSame([], $listing->getResolvers());
        self::assertFalse($listing->resolves());
    }

    public function testDeclinedResolutionDoesNotResolveAnAddress(): void
    {
        $resolver = $this->createMock(ShippingAddressResolverInterface::class);
        $resolver->expects($this->once())->method('resolve')->willReturn(null);

        self::assertFalse((new ShippingAddressResolverListing([$resolver]))->resolves());
    }

    public function testStopsAtFirstResolverWithAnAddress(): void
    {
        $declined = $this->createMock(ShippingAddressResolverInterface::class);
        $declined->expects($this->once())->method('resolve')->willReturn(null);
        $matched = $this->createMock(ShippingAddressResolverInterface::class);
        $matched->expects($this->once())->method('resolve')->willReturn($this->createMock(Address::class));
        $unused = $this->createMock(ShippingAddressResolverInterface::class);
        $unused->expects($this->never())->method('resolve');
        $resolvers = ['declined' => $declined, 'matched' => $matched, 'unused' => $unused];
        $listing = new ShippingAddressResolverListing($resolvers);

        self::assertSame($resolvers, $listing->getResolvers());
        self::assertTrue($listing->resolves());
    }

    public function testResolvesAnyAddressInterfaceImplementation(): void
    {
        $resolver = $this->createMock(ShippingAddressResolverInterface::class);
        $resolver->expects($this->once())->method('resolve')
            ->willReturn($this->createMock(AddressInterface::class));

        self::assertTrue((new ShippingAddressResolverListing([$resolver]))->resolves());
    }
}
