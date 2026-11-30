<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Util\Block\CssClassParser;

use LokiCheckout\Core\Util\Block\CssClassParser\GridClassParser;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Template;
use PHPUnit\Framework\TestCase;

final class GridClassParserTest extends TestCase
{
    public function testAddsClassesForGridChildrenWithoutOverwritingExistingClasses(): void
    {
        $parent = $this->getMockBuilder(Template::class)->disableOriginalConstructor()->onlyMethods([])->getMock();
        $parent->setData('grid', true);
        $block = $this->createMock(AbstractBlock::class);
        $block->method('getParentBlock')->willReturn($parent);

        self::assertSame(
            [
                'grid' => ['existing-span', 'loki-col-span'],
                'sortOrder' => 'order-[--loki-sort-order] order-(--loki-sort-order)',
            ],
            (new GridClassParser())->parse(['grid' => 'existing-span'], 'block', $block)
        );
    }

    public function testPreservesClassesWithoutAParentBlock(): void
    {
        $block = $this->createMock(AbstractBlock::class);
        $block->method('getParentBlock')->willReturn(false);
        $classes = ['existing'];

        self::assertSame($classes, (new GridClassParser())->parse($classes, 'block', $block));
    }

    public function testPreservesClassesWhenTheParentIsNotAGrid(): void
    {
        $block = $this->createMock(AbstractBlock::class);
        $parent = $this->getMockBuilder(Template::class)->disableOriginalConstructor()->onlyMethods([])->getMock();
        $block->method('getParentBlock')->willReturn($parent);
        $classes = ['existing'];

        self::assertSame($classes, (new GridClassParser())->parse($classes, 'block', $block));
    }

    public function testPreservesClassesOutsideBlockScopeWithoutCheckingTheParent(): void
    {
        $block = $this->createMock(AbstractBlock::class);
        $block->expects($this->never())->method('getParentBlock');

        self::assertSame(['existing'], (new GridClassParser())->parse(['existing'], 'label', $block));
    }
}
