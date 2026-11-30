<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Layout;

use LokiCheckout\Core\Layout\LayoutHandler;
use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config as ConfigFixture;

#[AppArea('frontend')]
final class LayoutHandlerTest extends LokiCheckoutTestCase
{
    public function testNonCheckoutHandlesAreUnchanged(): void
    {
        $handles = ['default', 'catalog_product_view'];
        $handler = $this->getObjectManager()->get(LayoutHandler::class);
        self::assertInstanceOf(LayoutHandler::class, $handler);

        self::assertSame($handles, $handler->get($handles));
    }

    #[ConfigFixture('loki_checkout/general/theme', 'onestep', 'store', 'default')]
    #[ConfigFixture('loki_checkout/general/grid_layout', 'default_grid', 'store', 'default')]
    public function testCheckoutAddsConfiguredSkinAndGridHandles(): void
    {
        $handler = $this->getObjectManager()->get(LayoutHandler::class);
        self::assertInstanceOf(LayoutHandler::class, $handler);
        $handles = $handler->get(['default', 'checkout_index_index']);

        self::assertSame(['default', 'checkout_index_index'], array_slice($handles, 0, 2));
        self::assertContains('loki_checkout', $handles);
        self::assertContains('loki_checkout_skin_onestep', $handles);
        self::assertContains('loki_checkout_theme_onestep', $handles);
        self::assertContains('loki_checkout_address_default_grid', $handles);
    }
}
