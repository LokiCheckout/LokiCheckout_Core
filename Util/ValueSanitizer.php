<?php declare(strict_types=1);

namespace LokiCheckout\Core\Util;

class ValueSanitizer
{
    public function sanitize(string $value, string $name = ''): string
    {
        $value = html_entity_decode($value);
        do {
            $previousValue = $value;
            $value = trim(strip_tags($value), " \f\n\r\t\v\x00");
        } while ($value !== $previousValue);

        $value = htmlentities($value);
        return $value;
    }
}
