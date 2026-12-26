<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Observer;

use Loki\Components\Util\Block\GetElementId;
use LokiCheckout\Core\Observer\AddHtmlAttributes;
use LokiCheckout\Core\Util\Html\PushHtmlAttributes;
use Magento\Framework\DataObject;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Text;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class AddHtmlAttributesTest extends TestCase
{
    public static function provideBlockNames(): array
    {
        return [
            'loki-checkout block' => ['loki-checkout.step.shipping', true],
            'exact prefix' => ['loki-checkout', true],
            'loki-components block' => ['loki-components.form', false],
            'unrelated block' => ['content', false],
            'prefix not at start' => ['x.loki-checkout.step', false],
            'similar prefix' => ['loki-checkou', false],
            'empty name' => ['', false],
            'no name' => [null, false],
        ];
    }

    #[DataProvider('provideBlockNames')]
    public function testOnlyLokiCheckoutBlocksReceiveAttributes(?string $name, bool $expected): void
    {
        $block = $this->createBlock(Template::class, $name);
        $transport = new DataObject(['html' => '<div>content</div>']);

        $this->execute($block, $transport);

        self::assertSame($expected ? 'pushed:<div>content</div>' : '<div>content</div>', $transport->getHtml());
    }

    public function testBlocksThatAreNotTemplatesAreIgnored(): void
    {
        $block = $this->createBlock(Text::class, 'loki-checkout.step');
        $transport = new DataObject(['html' => '<div>content</div>']);

        $this->execute($block, $transport);

        self::assertSame('<div>content</div>', $transport->getHtml());
    }

    public function testEmptyHtmlIsLeftAlone(): void
    {
        $block = $this->createBlock(Template::class, 'loki-checkout.step');
        $transport = new DataObject(['html' => '']);

        $this->execute($block, $transport);

        self::assertSame('', $transport->getHtml());
    }

    private function execute(AbstractBlock $block, DataObject $transport): void
    {
        $getElementId = $this->createStub(GetElementId::class);
        $getElementId->method('execute')->willReturn('element-id');

        $pushHtmlAttributes = $this->createStub(PushHtmlAttributes::class);
        $pushHtmlAttributes->method('execute')->willReturnCallback(
            static fn (string $html): string => 'pushed:' . $html
        );

        $event = new Event(['block' => $block, 'transport' => $transport]);
        (new AddHtmlAttributes($getElementId, $pushHtmlAttributes))->execute(new Observer(['event' => $event]));
    }

    private function createBlock(string $class, ?string $name): AbstractBlock
    {
        $block = (new ReflectionClass($class))->newInstanceWithoutConstructor();
        $block->setNameInLayout($name);

        return $block;
    }
}
