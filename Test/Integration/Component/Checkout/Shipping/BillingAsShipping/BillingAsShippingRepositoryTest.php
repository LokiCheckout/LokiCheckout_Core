<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Component\Checkout\Shipping\BillingAsShipping;

use LokiCheckout\Core\Component\Checkout\Shipping\BillingAsShipping\BillingAsShippingRepository;
use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use Magento\Quote\Test\Fixture\GuestCart;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use Magento\TestFramework\Fixture\DataFixture;

#[AppArea('frontend')]
#[DataFixture(GuestCart::class, as: 'cart')]
#[ConfigFixture('loki_checkout/fields/enable_same_as_billing', 1, 'store', 'default')]
final class BillingAsShippingRepositoryTest extends LokiCheckoutTestCase
{
    public function testEnablingCopiesBillingToShippingAndDisablingStopsCopying(): void
    {
        $quote = $this->getCart();
        $shipping = $quote->getShippingAddress();
        $billing = $quote->getBillingAddress();
        $shipping->setCity('Amsterdam');
        $billing->setCity('Delft');
        $repository = $this->getComponentRepository('loki-checkout.shipping.address.billing-as-shipping');
        self::assertInstanceOf(BillingAsShippingRepository::class, $repository);

        $repository->saveValue(true);
        self::assertSame(1, $shipping->getSameAsBilling());
        self::assertSame('Delft', $shipping->getCity());
        $billing->setCity('Utrecht');
        self::assertTrue($repository->getValue());
        self::assertSame('Utrecht', $shipping->getCity());

        $repository->saveValue(false);
        $billing->setCity('Rotterdam');
        self::assertSame(0, $shipping->getSameAsBilling());
        self::assertFalse($repository->getValue());
        self::assertSame('Utrecht', $shipping->getCity());
    }
}
