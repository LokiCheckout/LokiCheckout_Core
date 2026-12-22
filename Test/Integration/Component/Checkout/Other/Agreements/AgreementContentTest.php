<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Component\Checkout\Other\Agreements;

use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use Magento\CheckoutAgreements\Model\Agreement;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;

#[AppArea('frontend')]
final class AgreementContentTest extends LokiCheckoutTestCase
{
    private const TEMPLATE = 'LokiCheckout_Core::checkout/other/agreement/modal/content.phtml';

    public function testHtmlContentKeepsFormattingTags(): void
    {
        $html = $this->renderContent('<p>Our <b>terms</b> and <a href="/terms">conditions</a></p>', true);

        $this->assertStringContainsString('<b>terms</b>', $html);
        $this->assertStringContainsString('<p>', $html);
        $this->assertStringContainsString('href="/terms"', $html);
    }

    public function testHtmlContentKeepsTablesAndRules(): void
    {
        $content = '<table><thead><tr><th>Visiting address</th><th>Postal address</th></tr></thead>'
            . '<tbody><tr><td data-test="discard">Main Street</td><td>PO Box 42</td></tr></tbody>'
            . '<tfoot><tr><td>Office</td><td>Mailing</td></tr></tfoot></table>'
            . '<hr><h5>Article 1</h5><h6>Contact</h6><blockquote>Please contact us.</blockquote>';
        $html = $this->renderContent($content, true);

        $this->assertStringContainsString(
            '<table><thead><tr><th>Visiting address</th><th>Postal address</th></tr></thead>',
            $html
        );
        $this->assertStringContainsString('<tbody><tr><td>Main Street</td><td>PO Box 42</td></tr></tbody>', $html);
        $this->assertStringContainsString('<tfoot><tr><td>Office</td><td>Mailing</td></tr></tfoot></table>', $html);
        $this->assertStringContainsString('<hr>', $html);
        $this->assertStringContainsString('<h5>Article 1</h5>', $html);
        $this->assertStringContainsString('<h6>Contact</h6>', $html);
        $this->assertStringContainsString('<blockquote>Please contact us.</blockquote>', $html);
    }

    public function testMalformedHtmlContentIsRecoveredAndLibxmlStateRestored(): void
    {
        $previous = libxml_use_internal_errors(false);
        try {
            $html = $this->renderContent('<ol><li>a</li></ul></ol><p>Rest</p>', true);

            $this->assertStringContainsString('<ol><li>a</li></ol>', $html);
            $this->assertStringContainsString('<p>Rest</p>', $html);
            $this->assertFalse(libxml_use_internal_errors());
        } finally {
            libxml_use_internal_errors($previous);
        }
    }

    public function testHtmlContentStripsScriptsAndEventHandlers(): void
    {
        $content = '<p onclick="alert(1)">Terms</p><script>alert(2)</script>'
            . '<iframe src="https://example.com"></iframe><a href="javascript:alert(3)">link</a>';
        $html = $this->renderContent($content, true);

        $this->assertStringContainsString('Terms', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }

    public function testTextContentIsEscaped(): void
    {
        $html = $this->renderContent("<b>Terms</b>\nLine two", false);

        $this->assertStringContainsString('&lt;b&gt;Terms&lt;/b&gt;', $html);
        $this->assertStringContainsString('<br', $html);
    }

    private function renderContent(string $content, bool $isHtml): string
    {
        $agreement = $this->getObjectManager()->create(Agreement::class);
        $agreement->setContent($content);
        $agreement->setIsHtml($isHtml);

        $layout = $this->getObjectManager()->get(LayoutInterface::class);
        $block = $layout->createBlock(Template::class, 'loki-checkout.test.agreement.content');
        $block->setTemplate(self::TEMPLATE);
        $block->setData('agreement', $agreement);

        return (string)$block->toHtml();
    }
}
