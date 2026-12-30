<?php declare(strict_types=1);

namespace LokiCheckout\Core\Validator\Component;

use Loki\Components\Component\ComponentInterface;
use Loki\Components\Validator\ValidatorInterface;

class DobValidator implements ValidatorInterface
{
    public function __construct(
        private readonly int $minimumAge = 10,
        private readonly int $maximumAge = 150
    ) {
    }

    public function validate(mixed $value, ?ComponentInterface $component = null): bool|array
    {
        if (false === is_string($value) || empty($value)) {
            return true;
        }

        $dob = strtotime($value);
        if (false === $dob) {
            return [__('Please enter a valid date')];
        }

        if ($dob > time()) {
            return [__('Please enter a valid date of birth')];
        }

        $dateOfBirth = date('Y-m-d', $dob);
        if ($dateOfBirth > $this->getLatestDateOfBirth($component)) {
            return [__('You need to be at least %1 years old', $this->getMinimumAge($component))];
        }

        if ($dateOfBirth < $this->getEarliestDateOfBirth($component)) {
            return [__('You need to be younger than %1 years old', $this->getMaximumAge($component))];
        }

        return true;
    }

    public function getMinimumAge(?ComponentInterface $component = null): int
    {
        if ($component instanceof ComponentInterface) {
            $minimumAge = (int)$component->getBlock()->getMinimumAge();
            if ($minimumAge > 0) {
                return $minimumAge;
            }
        }

        return $this->minimumAge;
    }

    public function getMaximumAge(?ComponentInterface $component = null): int
    {
        if ($component instanceof ComponentInterface) {
            $maximumAge = (int)$component->getBlock()->getMaximumAge();
            if ($maximumAge > 0) {
                return $maximumAge;
            }
        }

        return $this->maximumAge;
    }

    public function getEarliestDateOfBirth(?ComponentInterface $component = null): string
    {
        $date = $this->getDateYearsAgo($this->getMaximumAge($component));

        return date('Y-m-d', (int)strtotime($date . ' +1 day'));
    }

    public function getLatestDateOfBirth(?ComponentInterface $component = null): string
    {
        return $this->getDateYearsAgo($this->getMinimumAge($component));
    }

    private function getDateYearsAgo(int $years): string
    {
        $year = (int)date('Y') - $years;
        $month = (int)date('n');
        $day = (int)date('j');
        if (false === checkdate($month, $day, $year)) {
            $day--;
        }

        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }
}
