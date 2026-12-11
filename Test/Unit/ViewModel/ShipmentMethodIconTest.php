<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\ViewModel;

use LokiCheckout\Core\Shipment\Icon\IconResolverContext;
use LokiCheckout\Core\Shipment\Icon\IconResolverContextFactory;
use LokiCheckout\Core\Shipment\Icon\IconResolverInterface;
use LokiCheckout\Core\Shipment\Icon\IconResolverListing;
use LokiCheckout\Core\Shipment\Icon\LayoutIconResolver;
use LokiCheckout\Core\Util\Html\IconSanitizer;
use LokiCheckout\Core\ViewModel\ShipmentMethodIcon;
use PHPUnit\Framework\TestCase;

final class ShipmentMethodIconTest extends TestCase
{
    public function testDisabledIconsDoNotCreateAContextOrRunResolvers(): void
    {
        $factory = $this->createMock(IconResolverContextFactory::class);
        $factory->expects($this->never())->method('create');
        $resolver = $this->createMock(IconResolverInterface::class);
        $resolver->expects($this->never())->method('resolve');

        $viewModel = new ShipmentMethodIcon($this->createListing([$resolver]), $factory, new IconSanitizer(), false);
        self::assertSame('', $viewModel->getIcon('flatrate_flatrate'));
    }

    public function testReturnsTheFirstResolvedIcon(): void
    {
        $context = $this->createMock(IconResolverContext::class);
        $factory = $this->createMock(IconResolverContextFactory::class);
        $factory->expects($this->once())->method('create')
            ->with(['shipmentMethodCode' => 'flatrate_flatrate', 'attributes' => ['width' => 25]])
            ->willReturn($context);
        $matched = $this->createMock(IconResolverInterface::class);
        $matched->expects($this->once())->method('resolve')->with($context)->willReturn('<svg><rect/></svg>');
        $unused = $this->createMock(IconResolverInterface::class);
        $unused->expects($this->never())->method('resolve');

        $viewModel = new ShipmentMethodIcon($this->createListing([$matched, $unused]), $factory, new IconSanitizer());
        self::assertSame('<svg><rect/></svg>', $viewModel->getIcon('flatrate_flatrate', ['width' => 25]));
    }

    public function testSanitizesTheResolvedIcon(): void
    {
        $factory = $this->createMock(IconResolverContextFactory::class);
        $factory->method('create')->willReturn($this->createMock(IconResolverContext::class));
        $resolver = $this->createMock(IconResolverInterface::class);
        $resolver->method('resolve')->willReturn('<svg onload="alert(1)"><script>alert(1)</script><rect/></svg>');

        $viewModel = new ShipmentMethodIcon($this->createListing([$resolver]), $factory, new IconSanitizer());
        self::assertSame('<svg><rect/></svg>', $viewModel->getIcon('flatrate_flatrate'));
    }

    /**
     * @param IconResolverInterface[] $iconResolvers
     */
    private function createListing(array $iconResolvers): IconResolverListing
    {
        $layoutIconResolver = $this->createMock(LayoutIconResolver::class);
        $layoutIconResolver->method('resolve')->willReturn(false);

        return new IconResolverListing($layoutIconResolver, $iconResolvers);
    }
}
