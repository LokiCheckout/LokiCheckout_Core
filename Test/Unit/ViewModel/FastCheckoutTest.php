<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\ViewModel;

use LokiCheckout\Core\ViewModel\FastCheckout;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\LayoutInterface;
use PHPUnit\Framework\TestCase;

final class FastCheckoutTest extends TestCase
{
    public function testRendersSortedBlocksBeforeContainersAndMakesVisibleContentAvailable(): void
    {
        $first = $this->createChildBlock(10, '<button>Pay first</button>');
        $second = $this->createChildBlock(20, '<button>Pay second</button>');
        $layout = $this->createMock(LayoutInterface::class);
        $layout->method('getBlock')->willReturnMap([
            ['second', $second],
            ['container', false],
            ['first', $first],
        ]);
        $layout->method('isBlock')->willReturnMap([
            ['second', true],
            ['container', false],
            ['first', true],
        ]);
        $layout->expects($this->once())->method('renderElement')->with('container')->willReturn('<div>Wallet</div>');
        $parent = $this->createMock(AbstractBlock::class);
        $parent->method('getLayout')->willReturn($layout);
        $parent->method('getChildNames')->willReturn(['second', 'container', 'first']);

        self::assertSame([
            'html' => "<button>Pay first</button>\n<button>Pay second</button>\n<div>Wallet</div>",
            'visible' => true,
        ], (new FastCheckout())->renderChildren($parent));
        self::assertSame($parent, $first->getData('ancestor_block'));
        self::assertSame($parent, $second->getData('ancestor_block'));
    }

    public function testIgnoresCommentsAndBlocksMarkedNotRenderedWhenDecidingVisibility(): void
    {
        $child = $this->createChildBlock(10, '<button>Unavailable</button>');
        $child->setData('not_rendered', true);
        $comment = " \n<!-- hidden\nwallet -->\t";
        $layout = $this->createMock(LayoutInterface::class);
        $layout->method('getBlock')->willReturnMap([['child', $child], ['container', false]]);
        $layout->method('isBlock')->willReturnMap([['child', true], ['container', false]]);
        $layout->method('renderElement')->with('container')->willReturn($comment);
        $parent = $this->createMock(AbstractBlock::class);
        $parent->method('getLayout')->willReturn($layout);
        $parent->method('getChildNames')->willReturn(['child', 'container']);

        self::assertSame([
            'html' => "<button>Unavailable</button>\n" . $comment,
            'visible' => false,
        ], (new FastCheckout())->renderChildren($parent));
    }

    public function testVisibleContainersCanMakeCheckoutVisibleWithoutAnyBlocks(): void
    {
        $layout = $this->createMock(LayoutInterface::class);
        $layout->method('getBlock')->willReturn(false);
        $layout->method('isBlock')->willReturn(false);
        $layout->expects($this->once())->method('renderElement')->with('container')->willReturn('<div>Wallet</div>');
        $parent = $this->createMock(AbstractBlock::class);
        $parent->method('getLayout')->willReturn($layout);
        $parent->method('getChildNames')->willReturn(['container']);

        self::assertSame(
            ['html' => '<div>Wallet</div>', 'visible' => true],
            (new FastCheckout())->renderChildren($parent)
        );
    }

    private function createChildBlock(int $order, string $html): Template
    {
        $block = $this->getMockBuilder(Template::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['toHtml'])
            ->getMock();
        $block->setData('sort_order', $order);
        $block->expects($this->once())->method('toHtml')->willReturn($html);

        return $block;
    }
}
