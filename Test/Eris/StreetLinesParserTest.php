<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use LokiCheckout\Core\Util\StreetLinesParser\StreetLinesParser;
use PHPUnit\Framework\TestCase;

final class StreetLinesParserTest extends TestCase
{
    use TestTrait;

    public function testUnsupportedCountriesAreLeftUnchanged(): void
    {
        $this->forAll(Generators::vector(3, Generators::string()), Generators::elements(['DE', 'US', '', 'nl']))
            ->then(function (array $parts, string $countryId): void {
                $parser = new StreetLinesParser(['nl' => 'NL', 'be' => 'BE']);

                self::assertSame($parts, $parser->parseStreetParts($parts, $countryId));
            });
    }

    public function testSingleLineIsSplitIntoStreetNumberAndAddition(): void
    {
        $this->forAll(
            Generators::elements(['Dorpsstraat', 'Rue de la Gare', '1e Jan Steenstraat', "'t Hof"]),
            Generators::choose(1, 9999),
            Generators::elements(['', 'A', 'bis', 'III']),
            Generators::elements(['', ' '])
        )->then(function (string $street, int $number, string $addition, string $glue): void {
            $line = ' ' . $street . ' ' . $number . $glue . $addition . ' ';
            $expected = array_values(array_filter([$street, (string)$number, $addition], 'strlen'));

            $parser = new StreetLinesParser(['NL']);

            self::assertSame($expected, $parser->parseStreetParts([$line, '', ''], 'NL'));
        });
    }

    public function testHouseNumberWithoutStreetKeepsTheStreetLineEmpty(): void
    {
        $this->forAll(Generators::choose(1, 9999), Generators::elements(['', 'a', 'BIS']))
            ->then(function (int $number, string $addition): void {
                $parser = new StreetLinesParser(['NL']);

                $parts = $parser->parseStreetParts([$number . $addition, '', ''], 'NL');
                while ($parts !== [] && end($parts) === '') {
                    array_pop($parts);
                }

                $expected = $addition === '' ? ['', (string)$number] : ['', (string)$number, $addition];
                self::assertSame($expected, $parts);
            });
    }
}
