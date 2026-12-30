<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Eris;

use DateTimeImmutable;
use Eris\Generators;
use Eris\TestTrait;
use LokiCheckout\Core\Validator\Component\DobValidator;
use PHPUnit\Framework\TestCase;

final class DobValidatorTest extends TestCase
{
    use TestTrait;

    public function testMinimumAgeFollowsTheBirthday(): void
    {
        $this->forAll(Generators::choose(1, 100), Generators::choose(-10, 10))
            ->then(function (int $age, int $offset): void {
                $today = new DateTimeImmutable('today');
                $dob = $today->modify('-' . $age . ' years')->modify($offset . ' days');
                $expected = $dob->modify('+' . $age . ' years') <= $today;

                $result = (new DobValidator($age, 200))->validate($dob->format('Y-m-d'));

                self::assertSame($expected, $result === true, $dob->format('Y-m-d'));
            });
    }

    public function testMaximumAgeFollowsTheBirthday(): void
    {
        $this->forAll(Generators::choose(11, 150), Generators::choose(-10, 10))
            ->then(function (int $age, int $offset): void {
                $today = new DateTimeImmutable('today');
                $dob = $today->modify('-' . $age . ' years')->modify($offset . ' days');
                $expected = $dob->modify('+' . $age . ' years') > $today;

                $result = (new DobValidator(10, $age))->validate($dob->format('Y-m-d'));

                self::assertSame($expected, $result === true, $dob->format('Y-m-d'));
            });
    }

    public function testDatePickerBoundsMatchValidation(): void
    {
        $this->forAll(Generators::choose(1, 100), Generators::choose(1, 100))
            ->then(function (int $minimumAge, int $span): void {
                $validator = new DobValidator($minimumAge, $minimumAge + $span);
                $latest = new DateTimeImmutable($validator->getLatestDateOfBirth());
                $earliest = new DateTimeImmutable($validator->getEarliestDateOfBirth());

                self::assertTrue($validator->validate($latest->format('Y-m-d')));
                self::assertTrue($validator->validate($earliest->format('Y-m-d')));
                self::assertIsArray($validator->validate($latest->modify('+1 day')->format('Y-m-d')));
                self::assertIsArray($validator->validate($earliest->modify('-1 day')->format('Y-m-d')));
            });
    }

    public function testFutureDatesAreRejected(): void
    {
        $this->forAll(Generators::choose(1, 20000))->then(function (int $days): void {
            $dob = (new DateTimeImmutable('today'))->modify('+' . $days . ' days')->format('Y-m-d');

            self::assertIsArray((new DobValidator())->validate($dob));
        });
    }
}
