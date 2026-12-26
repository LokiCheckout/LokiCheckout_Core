<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Observer;

use Loki\Components\Util\CamelCaseConvertor;
use LokiCheckout\Core\Observer\AssignAdditionalBlockVariables;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Text;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class AssignAdditionalBlockVariablesTest extends TestCase
{
    public static function provideBlockNames(): array
    {
        return [
            'loki-checkout block' => ['loki-checkout.step.shipping', 'LokiCheckoutStepShipping'],
            'loki-components block' => ['loki-components.form', 'LokiComponentsForm'],
            'exact checkout prefix' => ['loki-checkout', 'LokiCheckout'],
            'exact components prefix' => ['loki-components', 'LokiComponents'],
            'unrelated block' => ['content', null],
            'prefix not at start' => ['x.loki-components.form', null],
            'similar prefix' => ['loki-comp', null],
            'empty name' => ['', null],
            'no name' => [null, null],
        ];
    }

    #[DataProvider('provideBlockNames')]
    public function testComponentNameIsAssignedOnlyToLokiBlocks(?string $name, ?string $expected): void
    {
        $block = $this->createBlock(Template::class, $name);

        $this->execute($block);

        self::assertSame($expected, $block->getComponentName());
    }

    public function testExistingComponentNameIsKept(): void
    {
        $block = $this->createBlock(Template::class, 'loki-checkout.step');
        $block->setComponentName('Existing');

        $this->execute($block);

        self::assertSame('Existing', $block->getComponentName());
    }

    public function testBlocksThatAreNotTemplatesAreIgnored(): void
    {
        $block = $this->createBlock(Text::class, 'loki-checkout.step');

        $this->execute($block);

        self::assertNull($block->getComponentName());
    }

    private function execute(AbstractBlock $block): void
    {
        $event = new Event(['block' => $block]);
        (new AssignAdditionalBlockVariables(new CamelCaseConvertor()))->execute(new Observer(['event' => $event]));
    }

    private function createBlock(string $class, ?string $name): AbstractBlock
    {
        $block = (new ReflectionClass($class))->newInstanceWithoutConstructor();
        $block->setNameInLayout($name);

        return $block;
    }
}
