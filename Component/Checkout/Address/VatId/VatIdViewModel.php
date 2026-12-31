<?php declare(strict_types=1);

namespace LokiCheckout\Core\Component\Checkout\Address\VatId;

use Override;
use LokiCheckout\Core\Component\Base\AddressField\AddressFieldViewModel;
use Magento\Store\Model\ScopeInterface;

class VatIdViewModel extends AddressFieldViewModel
{
    #[Override]
    public function isAllowRendering(): bool
    {
        if (false === $this->isVatIdEnabled()) {
            return false;
        }

        if (false === $this->getContext()->getModuleConfig()->enableVatIdOnlyForCompany()) {
            return parent::isAllowRendering();
        }

        $company = $this->getAddressState()->get('company');
        if (!empty($company)) {
            return parent::isAllowRendering();
        }

        return false;
    }

    public function isRequired(): bool
    {
        $showCompany = (string)$this->getContext()->getScopeConfig()->getValue(
            'customer/address/taxvat_show',
            ScopeInterface::SCOPE_STORE
        );

        if ($showCompany === 'req') {
            return true;
        }

        return parent::isRequired();
    }

    /**
     * Magento shows the address VAT number with "Show VAT Number on Storefront"; "Show Tax/VAT Number" is kept as well
     */
    private function isVatIdEnabled(): bool
    {
        $scopeConfig = $this->getContext()->getScopeConfig();

        return $scopeConfig->isSetFlag('customer/address/taxvat_show', ScopeInterface::SCOPE_STORE)
            || $scopeConfig->isSetFlag('customer/create_account/vat_frontend_visibility', ScopeInterface::SCOPE_STORE);
    }
}
