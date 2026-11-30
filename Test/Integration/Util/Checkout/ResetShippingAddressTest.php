<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Util\Checkout;

use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use LokiCheckout\Core\Util\Checkout\ResetShippingAddress;
use Magento\Quote\Test\Fixture\GuestCart;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use Magento\TestFramework\Fixture\DataFixture;

#[AppArea('frontend')]
#[DataFixture(GuestCart::class, as: 'cart')]
final class ResetShippingAddressTest extends LokiCheckoutTestCase
{
    #[ConfigFixture('loki_checkout/fields/enable_same_as_billing', 1, 'store', 'default')]
    public function testResetCopiesBillingDetailsAndRestoresSameAddressDefault(): void
    {
        $quote = $this->getCart();
        $billing = $quote->getBillingAddress();
        $shipping = $quote->getShippingAddress();
        $billing->setFirstname('Alex')->setCity('Utrecht')->setCountryId('NL');
        $billing->setData('company', null);
        $shipping->setFirstname('Pickup')->setCity('Amsterdam')->setCompany('Pickup shop');
        $shipping->setSameAsBilling(0)->setSaveInAddressBook(1);

        $subject = $this->getObjectManager()->get(ResetShippingAddress::class);
        self::assertInstanceOf(ResetShippingAddress::class, $subject);
        $subject->reset();

        self::assertSame('Alex', $shipping->getFirstname());
        self::assertSame('Utrecht', $shipping->getCity());
        self::assertSame('NL', $shipping->getCountryId());
        self::assertNull($shipping->getCompany());
        self::assertSame(1, $shipping->getSameAsBilling());
        self::assertFalse($shipping->getSaveInAddressBook());
    }

    #[ConfigFixture('loki_checkout/fields/enable_same_as_billing', 0, 'store', 'default')]
    public function testResetDoesNotEnableDisabledSameAddressOption(): void
    {
        $shipping = $this->getCart()->getShippingAddress();
        $shipping->setSameAsBilling(1);

        $subject = $this->getObjectManager()->get(ResetShippingAddress::class);
        self::assertInstanceOf(ResetShippingAddress::class, $subject);
        $subject->reset();

        self::assertSame(0, $shipping->getSameAsBilling());
    }
}
