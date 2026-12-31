<?php declare(strict_types=1);

namespace LokiCheckout\Core\Plugin;

use Loki\Components\Component\ComponentInterface;
use Loki\Components\Util\Controller\RepositoryDispatcher;
use LokiCheckout\Core\Component\Checkout\Address\VatId\VatIdRepository;
use LokiCheckout\Core\Config\Config;

class SkipDisabledVatIdDispatchPlugin
{
    public function __construct(
        private readonly Config $config,
    ) {
    }

    public function aroundDispatch(
        RepositoryDispatcher $subject,
        callable $proceed,
        ComponentInterface $component,
        mixed $componentData
    ): void {
        // Guarded here, because other modules run lookups and writes in plugins around saveValue()
        if ($component->getRepository() instanceof VatIdRepository && false === $this->config->isVatIdEnabled()) {
            return;
        }

        $proceed($component, $componentData);
    }
}
