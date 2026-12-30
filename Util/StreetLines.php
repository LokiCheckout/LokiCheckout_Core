<?php declare(strict_types=1);

namespace LokiCheckout\Core\Util;

class StreetLines
{
    public function __construct(
        private string $streetName = '',
        private string $houseNumber = '',
        private string $houseNumberAddition = '',
        private string $street4 = '',
        private readonly string $countryId = '',
        private readonly int $maximumNumber = 2,
    ) {
    }

    public function setStreetName(string $streetName): void
    {
        $this->streetName = $streetName;
    }

    public function getStreetName(): string
    {
        switch ($this->maximumNumber) {
            case 4:
            case 3:
            case 2:
                return trim($this->streetName, " \f\n\r\t\v\x00");
            case 1:
                return $this->concatenate([
                    $this->streetName,
                    $this->houseNumber,
                    $this->houseNumberAddition,
                    $this->street4
                ]);
        }

        return '';
    }

    public function setHouseNumber(string $houseNumber): void
    {
        $this->houseNumber = $houseNumber;
    }

    public function getHouseNumber(): string
    {
        switch ($this->maximumNumber) {
            case 4:
            case 3:
                return trim($this->houseNumber, " \f\n\r\t\v\x00");
            case 2:
                return $this->concatenate([$this->houseNumber, $this->houseNumberAddition, $this->street4]);
        }

        return '';
    }

    public function setHouseNumberAddition(string $houseNumberAddition): void
    {
        $this->houseNumberAddition = $houseNumberAddition;
    }

    public function getHouseNumberAddition(): string
    {
        switch ($this->maximumNumber) {
            case 4:
                return trim($this->houseNumberAddition, " \f\n\r\t\v\x00");
            case 3:
                return $this->concatenate([$this->houseNumberAddition, $this->street4]);
        }

        return '';
    }

    public function getStreet4(): string
    {
        if ($this->maximumNumber === 4) {
            return trim($this->street4, " \f\n\r\t\v\x00");
        }

        return '';
    }

    public function toString(): string
    {
        return rtrim(implode("\n", $this->getLines()), " \f\n\r\t\v\x00");
    }

    public function getLines(): array
    {
        return array_slice([
            $this->getStreetName(),
            $this->getHouseNumber(),
            $this->getHouseNumberAddition(),
            $this->getStreet4(),
        ], 0, $this->maximumNumber);
    }

    public function getLineByIndex(int $index): string
    {
        $lines = $this->getLines();
        if (isset($lines[$index])) {
            return $lines[$index];
        }

        return '';
    }

    public function setLineByIndex(int $index, string $value): StreetLines
    {
        $streetName = ($index === 0) ? $value : $this->getStreetName();
        $houseNumber = ($index === 1) ? $value : $this->getHouseNumber();
        $houseNumberAddition = ($index === 2) ? $value : $this->getHouseNumberAddition();
        $street4 = ($index === 3) ? $value : $this->getStreet4();

        return new StreetLines(
            $streetName,
            $houseNumber,
            $houseNumberAddition,
            $street4,
            $this->getCountryId(),
            $this->maximumNumber
        );
    }

    private function concatenate(array $lines = []): string
    {
        $string = '';
        foreach ($lines as $line) {
            $string .= ' ' . trim($line, " \f\n\r\t\v\x00");
        }

        return trim($string, " \f\n\r\t\v\x00");
    }

    public function getCountryId(): string
    {
        return $this->countryId;
    }
}
