<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Component\Checkout\Other\Agreements;

use LokiCheckout\Core\Component\Checkout\Other\Agreements\AgreementContent;
use Magento\Framework\Escaper;
use Psr\Log\LoggerInterface;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

final class AgreementContentTest extends TestCase
{
    public function testValidHtmlIsKept(): void
    {
        $html = $this->createContent($this->createStub(LoggerInterface::class))
            ->sanitizeHtml('<p>Terms <b>apply</b></p><table><tr><td>A</td></tr></table>');

        $this->assertSame('<p>Terms <b>apply</b></p><table><tr><td>A</td></tr></table>', $html);
    }

    public function testMalformedHtmlIsRecoveredWithoutLogging(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->never())->method('critical');

        $html = $this->createContent($logger)->sanitizeHtml('<ol><li>a</li></ul></ol><p>Rest</p>');

        $this->assertSame('<ol><li>a</li></ol><p>Rest</p>', $html);
    }

    public function testScriptsAndEventHandlersAreStillRemoved(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->never())->method('critical');

        $html = $this->createContent($logger)->sanitizeHtml(
            '<p onclick="alert(1)">x</p><script>alert(2)</script><ul></ol>'
        );

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('onclick', $html);
    }

    public function testLibxmlStateIsRestored(): void
    {
        $content = $this->createContent($this->createStub(LoggerInterface::class));

        libxml_use_internal_errors(false);
        $content->sanitizeHtml('<ol></ul></ol>');
        $this->assertFalse(libxml_use_internal_errors());
        $this->assertSame([], libxml_get_errors());

        libxml_use_internal_errors(true);
        $content->sanitizeHtml('<ol></ul></ol>');
        $this->assertTrue(libxml_use_internal_errors());
        libxml_use_internal_errors(false);
    }

    private function createContent(LoggerInterface $logger): AgreementContent
    {
        $escaper = new Escaper();
        $property = new ReflectionProperty(Escaper::class, 'logger');
        $property->setValue($escaper, $logger);

        return new AgreementContent($escaper);
    }
}
