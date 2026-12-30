<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use LokiCheckout\Core\Validator\Component\IbanValidator;
use PHPUnit\Framework\TestCase;

final class IbanValidatorTest extends TestCase
{
    use TestTrait;

    private const LENGTHS = ['BE' => 16, 'NL' => 18, 'DE' => 22, 'GB' => 22, 'FR' => 27, 'NO' => 15, 'MT' => 31];

    public function testGeneratedIbanIsAcceptedInAnyFormatting(): void
    {
        $this->forAll($this->country(), $this->characters())->then(function (string $country, array $pool): void {
            $iban = $this->createIban($country, self::LENGTHS[$country], $pool);
            $validator = new IbanValidator();

            self::assertTrue($validator->validate($iban), $iban);
            self::assertTrue($validator->validate(strtolower(chunk_split($iban, 4, ' '))), $iban);
        });
    }

    public function testChangingASingleDigitIsRejected(): void
    {
        $this->forAll($this->country(), $this->characters(), Generators::nat(), Generators::choose(1, 9))
            ->then(function (string $country, array $pool, int $position, int $shift): void {
                $iban = $this->createIban($country, self::LENGTHS[$country], $pool);
                preg_match_all('/[0-9]/', $iban, $matches, PREG_OFFSET_CAPTURE);
                [$digit, $offset] = $matches[0][$position % count($matches[0])];
                $broken = substr_replace($iban, (string)(((int)$digit + $shift) % 10), $offset, 1);

                self::assertIsArray((new IbanValidator())->validate($broken), $broken);
            });
    }

    public function testWrongLengthForCountryIsRejected(): void
    {
        $this->forAll($this->country(), $this->characters(), Generators::elements([-1, 1]))
            ->then(function (string $country, array $pool, int $difference): void {
                $iban = $this->createIban($country, self::LENGTHS[$country] + $difference, $pool);

                self::assertIsArray((new IbanValidator())->validate($iban), $iban);
            });
    }

    private function country()
    {
        return Generators::elements(array_keys(self::LENGTHS));
    }

    private function characters()
    {
        return Generators::vector(31, Generators::elements(str_split('ABCXYZ0123456789')));
    }

    private function createIban(string $country, int $length, array $pool): string
    {
        $account = substr(implode('', $pool), 0, $length - 4);
        $digits = '';
        foreach (str_split($account . $country . '00') as $character) {
            $digits .= base_convert($character, 36, 10);
        }

        $remainder = 0;
        foreach (str_split($digits) as $digit) {
            $remainder = ($remainder * 10 + (int)$digit) % 97;
        }

        return $country . str_pad((string)(98 - $remainder), 2, '0', STR_PAD_LEFT) . $account;
    }
}
