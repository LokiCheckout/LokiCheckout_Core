<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Component\Checkout\Page;

use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use Magento\TestFramework\Fixture\DataFixture;

#[
    DataFixture(ProductFixture::class, as: 'product'),
    DataFixture(GuestCartFixture::class, as: 'cart'),
    DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
    AppArea('frontend'),
]
final class VatIdStorefrontVisibilityPageTest extends LokiCheckoutTestCase
{
    #[ConfigFixture('customer/address/taxvat_show', '', 'store', 'default')]
    #[ConfigFixture('customer/create_account/vat_frontend_visibility', '1', 'store', 'default')]
    #[ConfigFixture('loki_checkout/fields/enable_vat_id_only_for_company', '0', 'store', 'default')]
    #[ConfigFixture('loki_checkout/general/theme', 'onestep', 'store', 'default')]
    #[ConfigFixture('loki_checkout/fields/enable_same_as_billing', '0', 'store', 'default')]
    public function testVatIdIsShownWithStorefrontVisibility(): void
    {
        $this->dispatchToCheckout();

        $this->assertComponentsOnPage([
            'loki-checkout.shipping.address.vat_id',
            'loki-checkout.billing.address.vat_id',
        ]);
    }
}
