<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Observer;

use LokiCheckout\Core\Observer\AppendChildNameToBlockHtmlObserver;
use Magento\Framework\DataObject;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\LayoutInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use RuntimeException;

class AppendChildNameToBlockHtmlObserverTest extends TestCase
{
    public static function provideHtmlWithoutDiv(): array
    {
        return [
            'empty' => [''],
            'whitespace only' => [" \n\t "],
            'no div' => ['<span>content</span>'],
        ];
    }

    public function testAliasIsAppendedToTheFirstTagOfAGridChild(): void
    {
        $layout = $this->createMock(LayoutInterface::class);
        $layout->expects(self::once())->method('getElementAlias')->with('child.block')->willReturn('my_alias');

        $transport = new DataObject(['html' => '<div class="a"><div>inner</div></div>']);

        $this->execute($layout, $this->createBlock(true), $transport);

        self::assertSame(
            '<div class="a" data-child-name="my_alias"><div>inner</div></div>',
            $transport->getHtml()
        );
    }

    public function testAliasIsEscaped(): void
    {
        $layout = $this->createStub(LayoutInterface::class);
        $layout->method('getElementAlias')->willReturn('a"b');

        $transport = new DataObject(['html' => '<div>content</div>']);

        $this->execute($layout, $this->createBlock(true), $transport);

        self::assertSame('<div data-child-name="a&quot;b">content</div>', $transport->getHtml());
    }

    #[DataProvider('provideHtmlWithoutDiv')]
    public function testHtmlWithoutDivIsLeftAloneWithoutLookingUpTheAlias(string $html): void
    {
        $layout = $this->createMock(LayoutInterface::class);
        $layout->expects(self::never())->method('getElementAlias');

        $transport = new DataObject(['html' => $html]);

        $this->execute($layout, $this->createBlock(true), $transport);

        self::assertSame($html, $transport->getHtml());
    }

    public function testNonGridParentIsIgnoredWithoutLookingUpTheAlias(): void
    {
        $layout = $this->createMock(LayoutInterface::class);
        $layout->expects(self::never())->method('getElementAlias');

        $transport = new DataObject(['html' => '<div>content</div>']);

        $this->execute($layout, $this->createBlock(false), $transport);

        self::assertSame('<div>content</div>', $transport->getHtml());
    }

    public function testBlockWithoutParentIsIgnored(): void
    {
        $layout = $this->createMock(LayoutInterface::class);
        $layout->expects(self::never())->method('getElementAlias');

        $transport = new DataObject(['html' => '<div>content</div>']);

        $this->execute($layout, $this->createBlock(null), $transport);

        self::assertSame('<div>content</div>', $transport->getHtml());
    }

    public function testFailingParentLookupIsIgnored(): void
    {
        $layout = $this->createMock(LayoutInterface::class);
        $layout->expects(self::never())->method('getElementAlias');

        $block = $this->getMockBuilder(Template::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getParentBlock'])
            ->getMock();
        $block->method('getParentBlock')->willThrowException(new RuntimeException());

        $transport = new DataObject(['html' => '<div>content</div>']);

        $this->execute($layout, $block, $transport);

        self::assertSame('<div>content</div>', $transport->getHtml());
    }

    public function testUnknownAliasLeavesTheHtmlAlone(): void
    {
        $layout = $this->createMock(LayoutInterface::class);
        $layout->expects(self::once())->method('getElementAlias')->willReturn(false);

        $transport = new DataObject(['html' => '<div>content</div>']);

        $this->execute($layout, $this->createBlock(true), $transport);

        self::assertSame('<div>content</div>', $transport->getHtml());
    }

    private function execute(LayoutInterface $layout, Template $block, DataObject $transport): void
    {
        $event = new Event(['block' => $block, 'transport' => $transport]);
        (new AppendChildNameToBlockHtmlObserver($layout))->execute(new Observer(['event' => $event]));
    }

    private function createBlock(?bool $parentGrid): Template
    {
        $parent = null;
        if ($parentGrid !== null) {
            $parent = (new ReflectionClass(Template::class))->newInstanceWithoutConstructor();
            $parent->setData('grid', $parentGrid);
        }

        $block = $this->getMockBuilder(Template::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getParentBlock', 'getNameInLayout'])
            ->getMock();
        $block->method('getParentBlock')->willReturn($parent ?? false);
        $block->method('getNameInLayout')->willReturn('child.block');

        return $block;
    }
}
