<?php declare(strict_types=1);

namespace LokiCheckout\Core\Util;

use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;

class StoreHostnames
{
    public function __construct(
        private readonly StoreManagerInterface $storeManager,
    ) {
    }

    public function isStoreHostname(string $hostname): bool
    {
        $hostname = strtolower(trim($hostname, " \f\n\r\t\v\x00"));
        if ($hostname === '') {
            return false;
        }

        return in_array($hostname, $this->getHostnames(), true);
    }

    /**
     * @return string[]
     */
    public function getHostnames(): array
    {
        $hostnames = [];
        foreach ($this->storeManager->getStores() as $store) {
            foreach ([UrlInterface::URL_TYPE_LINK, UrlInterface::URL_TYPE_WEB] as $urlType) {
                foreach ([false, true] as $secure) {
                    $host = parse_url((string)$store->getBaseUrl($urlType, $secure), PHP_URL_HOST);
                    if (is_string($host) && $host !== '') {
                        $hostnames[] = strtolower($host);
                    }
                }
            }
        }

        return array_values(array_unique($hostnames));
    }
}
