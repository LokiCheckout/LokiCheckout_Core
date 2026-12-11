<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Plugin;

use LokiCheckout\Core\Plugin\AddCspInlineScriptsPlugin;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\View\Element\Template;
use Magento\TestFramework\Fixture\AppArea;
use PHPUnit\Framework\TestCase;
use Yireo\CspUtilities\Util\ReplaceInlineScripts;

#[AppArea('frontend')]
class AddCspInlineScriptsPluginTest extends TestCase
{
    private AddCspInlineScriptsPlugin $subject;

    protected function setUp(): void
    {
        $this->subject = ObjectManager::getInstance()->get(AddCspInlineScriptsPlugin::class);
    }

    public function testNonLokiBlockHtmlIsUnchanged(): void
    {
        $block = $this->createBlock('catalog.product.view', 'Magento_Catalog::script/example.phtml');

        $html = '<script>console.log(1)</script>';
        $result = $this->subject->afterToHtml($block, $html);

        $this->assertSame($html, $result);
    }

    public function testLokiBlockHtmlIsProcessed(): void
    {
        $block = $this->createBlock('loki-checkout.test', 'LokiCheckout_Core::script/logger.phtml');

        $html = '<div>no scripts here</div>';
        $result = $this->subject->afterToHtml($block, $html);

        $this->assertIsString($result);
        $this->assertStringContainsString('no scripts here', $result);
    }

    public function testScriptTemplateIsPassedToReplacer(): void
    {
        $block = $this->createBlock('loki-checkout.script.logger', 'LokiCheckout_Core::script/logger.phtml');

        $result = $this->getSubjectWithReplacer()->afterToHtml($block, '<script>console.log(1)</script>');

        $this->assertSame('REPLACED', $result);
    }

    public function testContentTemplateIsNotPassedToReplacer(): void
    {
        $block = $this->createBlock(
            'loki-checkout.agreements.agreement.modal.content',
            'LokiCheckout_Core::checkout/other/agreement/modal/content.phtml'
        );

        $html = '<p>Terms</p><script>alert(1)</script>';
        $result = $this->getSubjectWithReplacer()->afterToHtml($block, $html);

        $this->assertSame($html, $result);
    }

    public function testBlockWithoutTemplateIsNotPassedToReplacer(): void
    {
        $block = $this->createBlock('loki-checkout.container', '');

        $html = '<script>alert(1)</script>';
        $result = $this->getSubjectWithReplacer()->afterToHtml($block, $html);

        $this->assertSame($html, $result);
    }

    private function getSubjectWithReplacer(): AddCspInlineScriptsPlugin
    {
        $replaceInlineScripts = $this->createMock(ReplaceInlineScripts::class);
        $replaceInlineScripts->method('replace')->willReturn('REPLACED');

        return new AddCspInlineScriptsPlugin($replaceInlineScripts);
    }

    private function createBlock(string $name, string $template): Template
    {
        $block = ObjectManager::getInstance()->create(Template::class);
        $block->setNameInLayout($name);
        $block->setTemplate($template);

        return $block;
    }
}
