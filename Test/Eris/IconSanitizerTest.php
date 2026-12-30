<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Eris;

use DOMDocument;
use DOMXPath;
use Eris\Generators;
use Eris\TestTrait;
use LokiCheckout\Core\Util\Html\IconSanitizer;
use PHPUnit\Framework\TestCase;

final class IconSanitizerTest extends TestCase
{
    use TestTrait;

    public function testUnsafeMarkupNeverSurvives(): void
    {
        $fragments = [
            '<svg>', '</svg>', '<path d="M0 0h1v1z"/>', '<span>', '</span>', 'text', '&amp;', ' ',
            '<script>alert(1)</script>', '<iframe src="/a"></iframe>', '<foreignObject></foreignObject>',
            '<img src="javascript:alert(1)">', '<img src=" JaVa&#x09;Script:alert(1)"/>',
            '<span onclick="alert(1)" x-data="{}" formaction="/a">a</span>', '<g onload="a()"/>',
            '<use href="data:text/html,a"/>', '<animate attributeName="href" to="javascript:a"/>',
            '<style>@import "a";</style>', '<!-- comment -->', '<svg:script/>', '<<', '"', '>',
        ];
        $this->forAll(Generators::seq(Generators::elements($fragments)))->then(function (array $parts): void {
            $sanitizer = new IconSanitizer();
            $output = $sanitizer->sanitize($sanitizer->sanitize(implode('', $parts)));
            $xpath = $this->load($output);

            $forbidden = '//*[local-name()="script" or local-name()="iframe" or local-name()="foreignobject"]';
            self::assertSame(0, $xpath->query($forbidden)->length, $output);
            foreach ($xpath->query('//body//@*') as $attribute) {
                $name = strtolower($attribute->nodeName);
                self::assertDoesNotMatchRegularExpression('/^(on|x-(?!ignore$)|formaction$)/', $name, $output);
                $value = (string)preg_replace('/[\x00-\x20]+/', '', strtolower($attribute->value));
                if ($name === 'attributename') {
                    self::assertStringNotContainsString('href', $value, $output);
                }

                if (in_array($name, ['href', 'xlink:href', 'src'], true)) {
                    self::assertDoesNotMatchRegularExpression('/^(javascript:|data:text)/', $value, $output);
                }
            }

            self::assertSame($output, $sanitizer->sanitize($output));
        });
    }

    public function testSafeShapesAreKept(): void
    {
        $this->forAll(Generators::choose(1, 20), Generators::choose(0, 500))
            ->then(function (int $count, int $size): void {
                $shapes = str_repeat('<rect width="' . $size . '" height="' . $size . '" fill="#fff"/>', $count);
                $icon = '<svg viewBox="0 0 ' . $size . ' ' . $size . '">' . $shapes . '</svg>';

                self::assertSame($icon, (new IconSanitizer())->sanitize($icon));
            });
    }

    private function load(string $html): DOMXPath
    {
        $document = new DOMDocument();
        $document->loadHTML('<html><body>' . $html . '</body></html>', LIBXML_NOERROR | LIBXML_NOWARNING);

        return new DOMXPath($document);
    }
}
