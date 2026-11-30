<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Util\Block\CssStyleParser;

use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use LokiCheckout\Core\Util\Block\CssStyleParser\GridStyleParser;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Layout;
use Magento\Quote\Test\Fixture\GuestCart;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use Magento\TestFramework\Fixture\DataFixture;

#[AppArea('frontend')]
#[DataFixture(GuestCart::class, as: 'cart')]
#[ConfigFixture('loki_checkout/general/grid_layout', 'default_grid', 'store', 'default')]
final class GridStyleParserTest extends LokiCheckoutTestCase
{
    public function testLayersGridDefaultsAliasAndPositiveBlockOverrides(): void
    {
        $this->getCart();
        $objectManager = $this->getObjectManager();
        $layout = $objectManager->create(Layout::class);
        self::assertInstanceOf(Layout::class, $layout);
        $parent = $layout->createBlock(Template::class, 'test.address');
        $child = $layout->createBlock(Template::class, 'test.address.name');
        self::assertInstanceOf(Template::class, $parent);
        self::assertInstanceOf(Template::class, $child);
        $parent->setChild('firstname', $child);
        $child->setData('md_col_span', 4);
        $child->setData('col_span', 0);
        $parser = $objectManager->get(GridStyleParser::class);
        self::assertInstanceOf(GridStyleParser::class, $parser);
        $styles = ['color' => 'red'];

        self::assertSame($styles, $parser->parse($styles, $child));

        $parent->setData('grid', true);
        self::assertSame([
            'color' => 'red',
            '--loki-sort-order' => 20,
            '--loki-col-span' => 12,
            '--loki-md-col-span' => 4,
        ], $parser->parse($styles, $child));

        $unmapped = $layout->createBlock(Template::class, 'test.address.unmapped');
        self::assertInstanceOf(Template::class, $unmapped);
        $parent->setChild('unmapped', $unmapped);
        self::assertSame([
            '--loki-sort-order' => 0,
            '--loki-col-span' => 12,
            '--loki-md-col-span' => 6,
        ], $parser->parse([], $unmapped));
    }
}
