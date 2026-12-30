<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use LokiCheckout\Core\Util\ValueSanitizer;
use PHPUnit\Framework\TestCase;

final class ValueSanitizerTest extends TestCase
{
    use TestTrait;

    public function testSanitizedValueIsSafeAndStable(): void
    {
        $fragments = [
            '<b>', '</b>', '<script>', '</script>', '<', '>', ' ', "\n", "\t", 'a', 'é', '"', "'", '&',
            '&lt;', '&amp;', '&gt;', '&quot;', '<!--', '-->', '<img src=x onerror=y>',
        ];
        $this->forAll(Generators::seq(Generators::elements($fragments)))->then(function (array $parts): void {
            $sanitizer = new ValueSanitizer();
            $value = $sanitizer->sanitize(implode('', $parts));

            self::assertDoesNotMatchRegularExpression('/[<>"\']/', $value);
            self::assertSame($value, $sanitizer->sanitize($value));
        });
    }
}
