<?php
declare(strict_types=1);

namespace LokiCheckout\Core\Plugin;

use LokiCheckout\Core\Config\Config;
use Magento\Checkout\Model\CompositeConfigProvider;

class CleanCompositeConfigProviderPlugin
{
    public function __construct(private readonly Config $config)
    {
    }

    public function afterGetConfig(CompositeConfigProvider $compositeConfigProvider, array $config): array
    {
        if ($this->config->isEnabled()) {
            unset($config['postCodes']);
        }

        return $config;
    }
}
