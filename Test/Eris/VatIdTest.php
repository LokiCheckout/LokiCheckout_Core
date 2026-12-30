<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use LokiCheckout\Core\Filter\VatId;
use Loki\Components\Filter\FilterScope;
use PHPUnit\Framework\TestCase;

final class VatIdTest extends TestCase
{
    use TestTrait;

    public function testVatIdIsCanonicalAndStable(): void
    {
        $filter = new VatId();
        $scope = new FilterScope();
        $this->forAll(Generators::string())->then(function (string $input) use ($filter, $scope): void {
            $vatId = $filter->filter($input, $scope);
            self::assertMatchesRegularExpression('/^[A-Z0-9]*$/D', $vatId);
            self::assertSame($vatId, $filter->filter($vatId, $scope));
        });
    }

    public function testFormattingAndCaseDoNotMatter(): void
    {
        $filter = new VatId();
        $scope = new FilterScope();
        $this->forAll(
            Generators::seq(Generators::elements(str_split('ABNLXZ0123456789'))),
            Generators::elements([' ', '.', '-', '/', ' - '])
        )->then(function (array $characters, string $separator) use ($filter, $scope): void {
            $formatted = strtolower(implode($separator, $characters));
            self::assertSame(implode('', $characters), $filter->filter($formatted, $scope));
        });
    }
}
