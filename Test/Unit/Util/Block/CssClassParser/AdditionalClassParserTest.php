<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Util\Block\CssClassParser;

use LokiCheckout\Core\Config\Config;
use LokiCheckout\Core\Util\Block\CssClassParser\AdditionalClassParser;
use Magento\Framework\View\Element\AbstractBlock;
use PHPUnit\Framework\TestCase;

final class AdditionalClassParserTest extends TestCase
{
    public function testAppendsSkinAndGridLayoutClassesToCheckoutBlock(): void
    {
        $block = $this->createMock(AbstractBlock::class);
        $block->method('getNameInLayout')->willReturn('loki-checkout');
        $config = $this->createMock(Config::class);
        $config->method('getSkin')->willReturn('modern');
        $config->method('getGridLayoutName')->willReturn('wide');

        self::assertSame(
            ['existing', 'skin-modern', 'grid-layout-wide'],
            (new AdditionalClassParser($config))->parse(['existing'], 'block', $block)
        );
    }

    public function testLeavesOtherScopesAndBlocksUnchanged(): void
    {
        $block = $this->createMock(AbstractBlock::class);
        $block->method('getNameInLayout')->willReturn('loki-checkout.sidebar');
        $config = $this->createMock(Config::class);
        $config->expects($this->never())->method('getSkin');
        $config->expects($this->never())->method('getGridLayoutName');
        $parser = new AdditionalClassParser($config);
        $classes = ['existing'];

        self::assertSame($classes, $parser->parse($classes, 'block', $block));

        $checkout = $this->createMock(AbstractBlock::class);
        $checkout->expects($this->never())->method('getNameInLayout');
        self::assertSame($classes, $parser->parse($classes, 'label', $checkout));
    }
}
