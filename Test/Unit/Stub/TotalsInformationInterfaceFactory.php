<?php declare(strict_types=1);

namespace Magento\Checkout\Api\Data;

if (!class_exists(TotalsInformationInterfaceFactory::class)) {
    class TotalsInformationInterfaceFactory
    {
        public function create(array $data = []): TotalsInformationInterface
        {
            throw new \LogicException('Stub factory');
        }
    }
}
