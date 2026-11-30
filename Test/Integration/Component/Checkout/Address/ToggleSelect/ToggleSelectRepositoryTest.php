<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Component\Checkout\Address\ToggleSelect;

use LokiCheckout\Core\Component\Checkout\Address\ToggleSelect\ToggleSelectRepository;
use LokiCheckout\Core\Test\Fixture\CustomerAddressFixture;
use LokiCheckout\Core\Test\Fixture\CustomerFixture;
use LokiCheckout\Core\Test\Fixture\CustomerLoggedInFixture;
use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use LokiCheckout\Core\ViewModel\CheckoutState;
use Magento\Quote\Test\Fixture\GuestCart;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;

#[
    AppArea('frontend'),
    DataFixture(GuestCart::class, as: 'cart'),
    DataFixture(CustomerFixture::class, ['email' => 'info@example.com'], as: 'customer'),
    DataFixture(CustomerAddressFixture::class, ['customer_id' => '$customer.id$']),
    DataFixture(CustomerLoggedInFixture::class, ['customer_id' => '$customer.id$']),
]
final class ToggleSelectRepositoryTest extends LokiCheckoutTestCase
{
    public function testNewAddressClearsSavedIdsForBothAddressesWhenLinked(): void
    {
        $quote = $this->getCart();
        $this->assertCustomerLoggedIn();
        $this->assertCustomerHasAddresses();
        $shipping = $quote->getShippingAddress();
        $billing = $quote->getBillingAddress();
        $checkoutState = $this->getObjectManager()->get(CheckoutState::class);
        self::assertInstanceOf(CheckoutState::class, $checkoutState);
        $addressId = $checkoutState->getCustomerSession()->getCustomer()->getDefaultShipping();
        self::assertNotEmpty($addressId);
        $shipping->setCustomerAddressId((int)$addressId)->setSameAsBilling(1);
        $billing->setCustomerAddressId((int)$addressId);

        $repository = $this->getComponentRepository('loki-checkout.shipping.address.toggle-select');
        self::assertInstanceOf(ToggleSelectRepository::class, $repository);
        $repository->saveValue(0);
        self::assertFalse($repository->getValue());
        self::assertSame((int)$addressId, $shipping->getCustomerAddressId());

        $repository->saveValue(1);
        self::assertTrue($repository->getValue());
        self::assertNull($shipping->getCustomerAddressId());
        self::assertNull($billing->getCustomerAddressId());

        $repository->saveValue(0);
        self::assertFalse($repository->getValue());
    }
}
