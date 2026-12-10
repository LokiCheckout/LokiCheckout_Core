<?php declare(strict_types=1);

namespace LokiCheckout\Core\Component\Checkout\Address\Region;

use LokiCheckout\Core\Component\Base\AddressField\AddressFieldViewModel;
use Magento\Store\Model\ScopeInterface;

class RegionViewModel extends AddressFieldViewModel
{
    public function isAllowRendering(): bool
    {
        // @todo: This does not work properly at sequential requests
        if ($this->getContext()->getModuleConfig()->hideRegionWhenOptional() && false === $this->isRequired()) {
            $this->allowRendering = false;
        }

        return parent::isAllowRendering();
    }

    public function isRequired(): bool
    {
        $countryId = $this->getAddressState()->get('country_id');
        if (empty($countryId)) {
            return true;
        }

        $scopeConfig = $this->getContext()->getScopeConfig();
        $countriesWithStateRequired = (string)$scopeConfig->getValue('general/region/state_required', ScopeInterface::SCOPE_STORE);
        if (empty($countriesWithStateRequired)) {
            return false;
        }

        $countriesWithStateRequired = explode(',', $countriesWithStateRequired);
        return in_array($countryId, $countriesWithStateRequired);
    }
}
