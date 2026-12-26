<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Observer;

use Loki\Components\Component\ComponentRegistry;
use LokiCheckout\Core\Config\Config;
use LokiCheckout\Core\Observer\AddDebuggingInfo;
use LokiCheckout\Core\ViewModel\ApplicationMode;
use Magento\Framework\DataObject;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\LayoutInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AddDebuggingInfoTest extends TestCase
{
    public static function provideBlockNames(): array
    {
        $prefixes = ['loki-checkout.', 'loki-components.'];

        return [
            'first prefix' => ['loki-checkout.step', $prefixes, true],
            'second prefix' => ['loki-components.form', $prefixes, true],
            'unrelated block' => ['content', $prefixes, false],
            'prefix not at start' => ['x.loki-checkout.step', $prefixes, false],
            'empty name' => ['', $prefixes, false],
            'no name' => [null, $prefixes, false],
            'no prefixes' => ['loki-checkout.step', [], false],
            'empty prefix matches everything' => ['content', [''], true],
            'regex characters are literal' => ['axb', ['a.b'], false],
            'regex characters match literally' => ['a.b.c', ['a.b'], true],
            'later prefix also matching' => ['loki-checkout.step', ['loki-', 'loki-checkout', 'other'], true],
        ];
    }

    #[DataProvider('provideBlockNames')]
    public function testPrefixesAreMatchedAtTheStartOfTheBlockName(?string $name, array $prefixes, bool $expected): void
    {
        $layout = $this->createMock(LayoutInterface::class);
        $layout->expects($expected ? self::once() : self::never())->method('getBlock')->willReturn(null);

        $this->execute($this->createBlock($name, $layout), $prefixes, true);
    }

    public function testNothingHappensOutsideDeveloperMode(): void
    {
        $layout = $this->createMock(LayoutInterface::class);
        $layout->expects(self::never())->method('getBlock');

        $this->execute($this->createBlock('loki-checkout.step', $layout), ['loki-checkout.'], false);
    }

    public function testDebugBlockItselfIsSkipped(): void
    {
        $layout = $this->createMock(LayoutInterface::class);
        $layout->expects(self::never())->method('getBlock');

        $this->execute($this->createBlock(AddDebuggingInfo::DEBUG_BLOCK, $layout), ['loki-checkout.'], true);
    }

    public function testBlocksThatAreNotTemplatesAreIgnored(): void
    {
        $block = $this->getMockBuilder(AbstractBlock::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getNameInLayout', 'getLayout'])
            ->getMock();
        $block->method('getNameInLayout')->willReturn('loki-checkout.step');
        $block->expects(self::never())->method('getLayout');

        $this->execute($block, ['loki-checkout.'], true);
    }

    private function execute(AbstractBlock $block, array $prefixes, bool $developerMode): void
    {
        $applicationMode = $this->createStub(ApplicationMode::class);
        $applicationMode->method('isDeveloperMode')->willReturn($developerMode);

        $subject = new AddDebuggingInfo(
            $this->createStub(ComponentRegistry::class),
            $this->createStub(Config::class),
            $applicationMode,
            $prefixes
        );

        $transport = new DataObject(['html' => '<div>content</div>']);
        $subject->execute(new Observer(['event' => new Event(['block' => $block, 'transport' => $transport])]));

        self::assertSame('<div>content</div>', $transport->getHtml());
    }

    private function createBlock(?string $name, LayoutInterface $layout): Template
    {
        $block = $this->getMockBuilder(Template::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getNameInLayout', 'getLayout'])
            ->getMock();
        $block->method('getNameInLayout')->willReturn($name);
        $block->method('getLayout')->willReturn($layout);

        return $block;
    }
}
