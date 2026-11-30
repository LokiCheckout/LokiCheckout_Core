<?php
declare(strict_types=1);

namespace LokiCheckout\Core\Util;

use Magento\Directory\Model\ResourceModel\Region\CollectionFactory as RegionCollectionFactory;
use Magento\Quote\Api\Data\AddressInterface;

class RegionProvider
{
    public function __construct(
        private readonly RegionCollectionFactory $regionCollectionFactory,
    ) {
    }

    public function getRegionId(string $countryId, string $regionName): int
    {
        $regionId = $this->getRegionIdByField($countryId, 'default_name', $regionName);
        if ($regionId > 0) {
            return $regionId;
        }

        return $this->getRegionIdByField($countryId, 'code', $regionName);
    }

    private function getRegionIdByField(string $countryId, string $field, string $value): int
    {
        $regionCollection = $this->regionCollectionFactory->create();
        $regionCollection->addFieldToFilter('country_id', ['eq' => $countryId]);
        $regionCollection->addFieldToFilter($field, ['eq' => $value]);

        return (int)$regionCollection->getFirstItem()->getId();
    }

    public function saveRegionToAddress(AddressInterface $address, string $regionName)
    {
        $regionId = $this->getRegionId($address->getCountryId(), $regionName);
        if ($regionId > 0) {
            $address->setRegionId($this->getRegionId($address->getCountryId(), $regionName));
        }

        $address->setRegionCode($regionName);
        $address->setRegion($regionName);
    }
}
