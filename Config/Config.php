<?php declare(strict_types=1);

namespace LokiCheckout\Core\Config;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Module\Manager as ModuleManager;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\ScopeInterface;
use RuntimeException;
use LokiCheckout\Core\Config\XmlConfig\Value\GridLayout;
use LokiCheckout\Core\Config\XmlConfig\Value\GridLayout\Grid;
use LokiCheckout\Core\Layout\CountrySpecificLayoutHandler;
use LokiCheckout\Core\ViewModel\CheckoutState;

class Config implements ArgumentInterface
{
    /** @var array<string, array{layout: GridLayout, grids: array<string, Grid>}> */
    private array $gridsByLayout = [];

    public function __construct(
        private readonly CheckoutState $checkoutState,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly ModuleManager $moduleManager,
        private readonly XmlConfig $xmlConfig,
        private readonly LayoutConfig $layoutConfig,
    ) {
    }

    public function isLokiCheckout(): bool
    {
        // @todo: Find a better way to do this
        // @todo: Implement this method everywhere
        return true;
    }

    public function isEnabled(): bool
    {
        if (false === $this->moduleManager->isEnabled('Loki_Components')) {
            return false;
        }

        if (false === $this->moduleManager->isEnabled('LokiCheckout_Core')) {
            return false;
        }

        return (bool)$this->scopeConfig->getValue(
            'loki_checkout/general/enable',
            ScopeInterface::SCOPE_STORE
        );
    }

    public function getLicenseKey(): string
    {
        return (string)$this->scopeConfig->getValue(
            'loki_checkout/general/license_key',
            ScopeInterface::SCOPE_STORE
        );
    }

    public function getSkin(): string
    {
        /* this path will be renamed to `loki_checkout/general/skin` in 3.0 */
        $path = 'loki_checkout/general/theme';

        $skin = (string)$this->scopeConfig->getValue(
            $path,
            ScopeInterface::SCOPE_STORE
        );

        if (false === array_key_exists($skin, $this->xmlConfig->getSkins())) {
            return 'default';
        }

        return $skin;
    }

    /**
     * @deprecated Use getSkin() instead
     */
    public function getTheme(): string
    {
        return $this->getSkin();
    }

    public function getGridLayoutName(): string
    {
        $gridLayout = (string)$this->scopeConfig->getValue(
            'loki_checkout/general/grid_layout',
            ScopeInterface::SCOPE_STORE
        );

        if (false === array_key_exists($gridLayout, $this->xmlConfig->getGridLayouts())) {
            return 'default_grid';
        }

        return $gridLayout;
    }

    public function getGridLayout(): GridLayout
    {
        return $this->xmlConfig->getGridLayout($this->getGridLayoutName());
    }

    public function getGrid(AbstractBlock $block): Grid
    {
        $gridLayoutName = (string)$block->getGridLayout();

        if (empty($gridLayoutName)) {
            $gridLayoutName = $this->getGridLayoutName();
        }

        $gridLayout = $this->xmlConfig->getGridLayout($gridLayoutName);
        $countryId = $this->getCurrentCountryId((string)$block->getGridAddressType());

        if (($this->gridsByLayout[$gridLayoutName]['layout'] ?? null) !== $gridLayout) {
            $this->gridsByLayout[$gridLayoutName] = ['layout' => $gridLayout, 'grids' => []];
        }

        return $this->gridsByLayout[$gridLayoutName]['grids'][$countryId] ??=
            $this->resolveGrid($gridLayout, $countryId);
    }

    private function resolveGrid(GridLayout $gridLayout, string $countryId): Grid
    {
        try {
            return $gridLayout->getGridByCountryId($countryId);
        } catch (RuntimeException $e) {
        }

        try {
            return $gridLayout->getGridByName('default');
        } catch (RuntimeException $e) {
        }

        $grids = $gridLayout->getGrids();

        return array_shift($grids);
    }

    private function getCurrentCountryId(string $addressType = ''): string
    {
        if (false === $this->checkoutState->getCheckoutSession()->getQuoteId() > 0) {
            return '';
        }

        $countryId = $this->getQuoteCountryId($addressType);
        if ($countryId === '') {
            return strtoupper(CountrySpecificLayoutHandler::UNKNOWN_COUNTRY_ID);
        }

        return $countryId;
    }

    private function getQuoteCountryId(string $addressType): string
    {
        $quote = $this->checkoutState->getQuote();
        if ($quote->isVirtual()) {
            return (string)$quote->getBillingAddress()->getCountryId();
        }

        $shippingCountryId = (string)$quote->getShippingAddress()->getCountryId();
        if ($addressType !== 'billing') {
            return $shippingCountryId;
        }

        $billingCountryId = (string)$quote->getBillingAddress()->getCountryId();
        if (empty($billingCountryId)) {
            return $shippingCountryId;
        }

        return $billingCountryId;
    }

    public function isDebug(): bool
    {
        return (bool)$this->getValue('loki_checkout/debug/enable');
    }

    public function addDebugBlock(): bool
    {
        if (false === $this->isDebug()) {
            return false;
        }

        return (bool)$this->getValue('loki_checkout/debug/debug_block');
    }

    public function addHtmlHints(): bool
    {
        if (false === $this->isDebug()) {
            return false;
        }

        return (bool)$this->getValue('loki_checkout/debug/html_hints');
    }

    public function enableSameAsBilling(): bool
    {
        return (bool)$this->getValue('loki_checkout/fields/enable_same_as_billing');
    }

    /**
     * Magento shows the address VAT number with "Show VAT Number on Storefront"; "Show Tax/VAT Number" is kept as well
     */
    public function isVatIdEnabled(): bool
    {
        return (bool)$this->getValue('customer/address/taxvat_show')
            || (bool)$this->getValue('customer/create_account/vat_frontend_visibility');
    }

    public function enableVatIdOnlyForCompany(): bool
    {
        return (bool)$this->getValue('loki_checkout/fields/enable_vat_id_only_for_company');
    }

    public function hideRegionWhenOptional(): bool
    {
        return (bool)$this->getValue('loki_checkout/fields/hide_region_when_optional');
    }

    public function capitalizeCountryInPreview(): bool
    {
        return (bool)$this->getValue('loki_checkout/fields/capitalize_country_in_preview');
    }

    public function selectDefaultShippingMethod(): bool
    {
        return (bool)$this->getValue('loki_checkout/shipping/select_default_shipping_method');
    }

    public function selectDefaultPaymentMethod(): bool
    {
        return (bool)$this->getValue('loki_checkout/billing/select_default_payment_method');
    }

    public function isNewsletterCheckedByDefault(): bool
    {
        return (bool)$this->getValue('loki_checkout/newsletter/default_value');
    }

    public function getMaxCartItemsToShowByDefault(): int
    {
        $value = (int)$this->getValue('loki_checkout/cart/max_items_visible_count');

        if ($value > 0) {
            return $value;
        }

        return 3;
    }

    public function getMaxCartItemsToDisplay(): int
    {
        return (int)$this->getValue('checkout/options/max_items_display_count');
    }

    private function getValue(string $path): mixed
    {
        if ($this->layoutConfig->has($path)) {
            return $this->layoutConfig->getValue($path);
        }

        return $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE);
    }
}
