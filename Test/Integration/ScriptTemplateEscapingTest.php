<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;

#[AppArea('frontend')]
final class ScriptTemplateEscapingTest extends LokiCheckoutTestCase
{
    public function testPostcodePatternsAreRenderedAsJson(): void
    {
        $html = $this->render('LokiCheckout_Core::script/validator/postcode.phtml');

        $this->assertStringContainsString('new RegExp(pattern.pattern)', $html);
        $this->assertSame(1, preg_match('/Object\.entries\((\{.*?\})\)\)/s', $html, $matches));

        $patterns = json_decode($matches[1], true);
        $this->assertIsArray($patterns);
        $this->assertArrayHasKey('NL', $patterns);

        foreach ($patterns['NL'] as $pattern) {
            $this->assertArrayHasKey('example', $pattern);
            $this->assertNotFalse(@preg_match('#' . str_replace('#', '\#', $pattern['pattern']) . '#', ''));
        }
    }

    public function testTranslatedMessagesAreJsEscaped(): void
    {
        $html = $this->render('LokiCheckout_Core::script/validator/number.phtml');

        $this->assertStringContainsString(
            "text: 'Value\\u0020must\\u0020contain\\u0020numbers\\u0020only'",
            $html
        );
    }

    private function render(string $template): string
    {
        $layout = $this->getObjectManager()->get(LayoutInterface::class);
        $block = $layout->createBlock(Template::class, 'loki-checkout.test.' . md5($template));
        $block->setTemplate($template);

        return (string)$block->toHtml();
    }
}
