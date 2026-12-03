<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Component\Checkout\Billing\ShippingAsBilling;

use LokiCheckout\Core\Component\Checkout\Billing\ShippingAsBilling\ShippingAsBillingRepository;
use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use Magento\Catalog\Test\Fixture\Product;
use Magento\Quote\Test\Fixture\AddProductToCart;
use Magento\Quote\Test\Fixture\GuestCart;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use Magento\TestFramework\Fixture\DataFixture;

#[AppArea('frontend')]
#[DataFixture(Product::class, as: 'product')]
#[DataFixture(GuestCart::class, as: 'cart')]
#[DataFixture(AddProductToCart::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$'])]
#[ConfigFixture('loki_checkout/fields/enable_same_as_billing', 1, 'store', 'default')]
final class ShippingAsBillingRepositoryTest extends LokiCheckoutTestCase
{
    public function testEnablingCopiesShippingToBillingAndDisablingStopsCopying(): void
    {
        $quote = $this->getCart();
        $shipping = $quote->getShippingAddress();
        $billing = $quote->getBillingAddress();
        $shipping->setCity('Amsterdam')->setCountryId('NL');
        $billing->setCity('Delft')->setCountryId('NL');
        $repository = $this->getComponentRepository('loki-checkout.billing.address.shipping-as-billing');
        self::assertInstanceOf(ShippingAsBillingRepository::class, $repository);

        $repository->saveValue(true);
        self::assertSame(1, $shipping->getSameAsBilling());
        self::assertTrue($repository->getValue());
        self::assertSame('Amsterdam', $billing->getCity());

        $repository->saveValue(false);
        $shipping->setCity('Utrecht');
        self::assertSame(0, $shipping->getSameAsBilling());
        self::assertFalse($repository->getValue());
        self::assertSame('Amsterdam', $billing->getCity());
    }
}
