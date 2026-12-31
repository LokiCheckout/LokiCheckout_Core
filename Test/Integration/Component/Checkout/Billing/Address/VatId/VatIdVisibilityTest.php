<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Component\Checkout\Billing\Address\VatId;

use Loki\Components\Component\ComponentInterface;
use Loki\Components\Util\Controller\RepositoryDispatcher;
use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use Magento\TestFramework\Fixture\DataFixture;

#[
    DataFixture(GuestCartFixture::class, as: 'cart'),
    AppArea('frontend'),
    ConfigFixture('loki_checkout/fields/enable_same_as_billing', '0', 'store', 'default'),
]
final class VatIdVisibilityTest extends LokiCheckoutTestCase
{
    private const BLOCK_NAME = 'loki-checkout.billing.address.vat_id';

    #[ConfigFixture('customer/address/taxvat_show', '', 'store', 'default')]
    #[ConfigFixture('customer/create_account/vat_frontend_visibility', '0', 'store', 'default')]
    public function testDisabledVatIdIsNeitherRenderedNorSaved(): void
    {
        $this->getCart();
        $component = $this->getCheckoutComponent(self::BLOCK_NAME);

        $this->assertFalse($component->getViewModel()->isAllowRendering());

        $this->dispatchValue($component, 'NL000000000B00');
        $this->assertEmpty($this->getQuote()->getBillingAddress()->getVatId());
    }

    #[ConfigFixture('customer/address/taxvat_show', '', 'store', 'default')]
    #[ConfigFixture('customer/create_account/vat_frontend_visibility', '1', 'store', 'default')]
    #[ConfigFixture('loki_checkout/fields/enable_vat_id_only_for_company', '0', 'store', 'default')]
    public function testStorefrontVisibilityShowsAndSavesOptionalVatId(): void
    {
        $this->getCart();
        $component = $this->getCheckoutComponent(self::BLOCK_NAME);

        $this->assertTrue($component->getViewModel()->isAllowRendering());
        $this->assertFalse($component->getViewModel()->isRequired());

        $this->dispatchValue($component, 'NL000000000B00');
        $this->assertSame('NL000000000B00', $this->getQuote()->getBillingAddress()->getVatId());
        $this->assertEmpty($this->getQuote()->getShippingAddress()->getVatId());
    }

    #[ConfigFixture('customer/address/taxvat_show', '', 'store', 'default')]
    #[ConfigFixture('customer/create_account/vat_frontend_visibility', '1', 'store', 'default')]
    #[ConfigFixture('loki_checkout/fields/enable_vat_id_only_for_company', '1', 'store', 'default')]
    public function testCompanyOnlyModeNeedsABillingCompany(): void
    {
        $this->getCart();
        $component = $this->getCheckoutComponent(self::BLOCK_NAME);

        $this->getQuote()->getShippingAddress()->setCompany('Acme');
        $this->assertFalse($component->getViewModel()->isAllowRendering());

        $this->getQuote()->getBillingAddress()->setCompany('Acme');
        $this->assertTrue($component->getViewModel()->isAllowRendering());
    }

    private function dispatchValue(ComponentInterface $component, string $value): void
    {
        Bootstrap::getObjectManager()->get(RepositoryDispatcher::class)->dispatch($component, $value);
    }
}
