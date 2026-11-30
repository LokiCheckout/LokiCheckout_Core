<?php declare(strict_types=1);

namespace LokiCheckout\Core\Component\Checkout\Address\Region;

use LokiCheckout\Core\Component\Base\AddressField\AddressFieldRepository;

class RegionRepository extends AddressFieldRepository
{
    public function getValue(): mixed
    {
        $regionId = $this->getAddressState()->get('region_id');
        if (is_numeric($regionId) && $regionId > 0) {
            return (string)$regionId;
        }

        $region = $this->getAddressState()->get('region');

        return is_scalar($region) ? (string)$region : '';
    }

    public function saveValue(mixed $value): void
    {
        if (is_numeric($value)) {
            $this->getAddressState()->set('region_id', (string)$value);
        } else {
            $this->getAddressState()->set('region_id', '0');
        }

        $this->getAddressState()->set('region', is_scalar($value) ? (string)$value : '');
    }
}
