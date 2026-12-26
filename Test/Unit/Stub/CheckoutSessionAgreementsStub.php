<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Stub;

use ReflectionClass;

class CheckoutSessionAgreementsStub extends CheckoutSessionDataStub
{
    public static function create(): self
    {
        /** @var self $stub */
        $stub = (new ReflectionClass(self::class))->newInstanceWithoutConstructor();

        return $stub;
    }

    public function getAgreementIds(): mixed
    {
        return $this->getData('agreement_ids');
    }
}
