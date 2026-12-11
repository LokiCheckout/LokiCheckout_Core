<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Util;

use LokiCheckout\Core\Util\StoreHostnames;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

class StoreHostnamesTest extends TestCase
{
    public function testStoreHostnamesAreMatchedCaseInsensitive(): void
    {
        $subject = new StoreHostnames($this->createStoreManager([
            'https://shop.example.com/',
            'https://Other.Example.org/nl/',
        ]));

        $this->assertTrue($subject->isStoreHostname('shop.example.com'));
        $this->assertTrue($subject->isStoreHostname('OTHER.example.org'));
        $this->assertFalse($subject->isStoreHostname('example.com'));
        $this->assertFalse($subject->isStoreHostname('shop.example.com.evil.example'));
        $this->assertFalse($subject->isStoreHostname(''));
        $this->assertSame(['shop.example.com', 'other.example.org'], $subject->getHostnames());
    }

    /**
     * @param string[] $baseUrls
     */
    private function createStoreManager(array $baseUrls): StoreManagerInterface
    {
        $stores = [];
        foreach ($baseUrls as $baseUrl) {
            $store = $this->createStub(Store::class);
            $store->method('getBaseUrl')->willReturn($baseUrl);
            $stores[] = $store;
        }

        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStores')->willReturn($stores);

        return $storeManager;
    }
}
