<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use Loki\Components\Filter\FilterScope;
use LokiCheckout\Core\Filter\CountryId;
use PHPUnit\Framework\TestCase;

final class CountryIdTest extends TestCase
{
    use TestTrait;

    public function testCountryRemainsStableAcrossRepeatedAddressUpdates(): void
    {
        $filter = new CountryId();
        $scope = new FilterScope();
        $this->forAll(Generators::string())->then(function (string $input) use ($filter, $scope): void {
            $country = $filter->filter($input, $scope);
            self::assertMatchesRegularExpression('/^[A-Z]{0,2}$/D', $country);
            self::assertSame($country, $filter->filter($country, $scope));
            self::assertSame('BE', $filter->filter('be' . $input, $scope));
        });
    }
}
