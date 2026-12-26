<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Util\Block\CssStyleParser;

use LokiCheckout\Core\Config\Config;
use LokiCheckout\Core\Config\XmlConfig\Value\GridLayout;
use LokiCheckout\Core\Config\XmlConfig\Value\GridLayout\Grid;
use LokiCheckout\Core\Util\Block\CssStyleParser\GridStyleParser;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\LayoutInterface;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class GridStyleParserTest extends TestCase
{
    public function testReadsDefaultCssValuesFromOneLayoutLookup(): void
    {
        $parent = (new ReflectionClass(Template::class))->newInstanceWithoutConstructor();
        $parent->setData('grid', true);

        $block = $this->getMockBuilder(Template::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getParentBlock', 'getLayout', 'getNameInLayout'])
            ->getMock();
        $block->method('getParentBlock')->willReturn($parent);
        $block->expects(self::once())->method('getLayout')->willReturn($this->createStub(LayoutInterface::class));
        $block->method('getNameInLayout')->willReturn('child');

        $config = $this->createMock(Config::class);
        $config->expects(self::once())->method('getGridLayout')
            ->willReturn(new GridLayout('default_grid', 'Default', 90, 8, 4));
        $config->method('getGrid')->with($parent)->willReturn(new Grid('default', '', '', 99, 6, 6));

        self::assertSame([
            '--loki-sort-order' => 90,
            '--loki-col-span' => 8,
            '--loki-md-col-span' => 4,
        ], (new GridStyleParser($config))->parse([], $block));
    }
}
