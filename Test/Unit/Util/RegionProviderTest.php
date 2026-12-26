<?php
declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Util;

use LokiCheckout\Core\Util\RegionProvider;
use Magento\Directory\Model\Region;
use Magento\Directory\Model\ResourceModel\Region\Collection;
use Magento\Directory\Model\ResourceModel\Region\CollectionFactory;
use Magento\Quote\Api\Data\AddressInterface;
use PHPUnit\Framework\TestCase;

class RegionProviderTest extends TestCase
{
    public function testSaveRegionToAddressLooksUpMatchingRegionOnce(): void
    {
        $region = $this->createStub(Region::class);
        $region->method('getId')->willReturn(12);

        $collection = $this->createStub(Collection::class);
        $collection->method('getFirstItem')->willReturn($region);

        $collectionFactory = $this->createMock(CollectionFactory::class);
        $collectionFactory->expects($this->once())->method('create')->willReturn($collection);

        $address = $this->createMock(AddressInterface::class);
        $address->method('getCountryId')->willReturn('US');
        $address->expects($this->once())->method('setRegionId')->with(12);
        $address->expects($this->once())->method('setRegionCode')->with('California');
        $address->expects($this->once())->method('setRegion')->with('California');

        $regionProvider = new RegionProvider($collectionFactory);
        $regionProvider->saveRegionToAddress($address, 'California');
    }
}
