<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use LokiCheckout\Core\Util\StreetLines;
use PHPUnit\Framework\TestCase;

final class StreetLinesTest extends TestCase
{
    use TestTrait;

    public function testLinesAreTrimmedAndLimitedToTheMaximum(): void
    {
        $this->forAll(Generators::choose(1, 4), Generators::vector(4, $this->line()))
            ->then(function (int $maximum, array $values): void {
                $lines = (new StreetLines(...[...$values, 'NL', $maximum]))->getLines();

                self::assertCount($maximum, $lines);
                foreach ($lines as $line) {
                    self::assertSame(trim($line, " \f\n\r\t\v\x00"), $line);
                }
            });
    }

    public function testSettingALineKeepsTheOtherLines(): void
    {
        $this->forAll(
            Generators::choose(1, 4),
            Generators::nat(),
            Generators::vector(4, $this->line()),
            $this->line()
        )->then(function (int $maximum, int $position, array $values, string $value): void {
            $index = $position % $maximum;
            $streetLines = new StreetLines(...[...$values, 'NL', $maximum]);
            $expected = $streetLines->getLines();
            $expected[$index] = trim($value, " \f\n\r\t\v\x00");

            $updated = $streetLines->setLineByIndex($index, $value);

            self::assertSame($expected, $updated->getLines());
            self::assertSame('NL', $updated->getCountryId());
        });
    }

    private function line()
    {
        return Generators::elements(['', ' ', 'Main Street', ' 12 ', "a\n", "\tbis", '3']);
    }
}
