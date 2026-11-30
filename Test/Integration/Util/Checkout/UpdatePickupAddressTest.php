<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Util\Checkout;

use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use LokiCheckout\Core\Util\Checkout\UpdatePickupAddress;
use Magento\Quote\Api\Data\AddressInterface;
use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Test\Fixture\GuestCart;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;

#[AppArea('frontend')]
#[DataFixture(GuestCart::class, as: 'cart')]
final class UpdatePickupAddressTest extends LokiCheckoutTestCase
{
    public function testPickupReplacesDestinationWithoutChangingRecipientOrBilling(): void
    {
        $quote = $this->getCart();
        $shipping = $quote->getShippingAddress();
        $shipping->setFirstname('Alex')->setLastname('Buyer')->setCity('Utrecht');
        $shipping->setSameAsBilling(1)->setSaveInAddressBook(1);
        $quote->getBillingAddress()->setCity('Utrecht');

        $pickup = $this->getObjectManager()->create(Address::class);
        self::assertInstanceOf(Address::class, $pickup);
        $pickup->setFirstname('Pickup')->setLastname('Shop')->setCompany('Parcel Shop');
        $pickup->setCity('Amsterdam')->setPostcode('1012AB')->setCountryId('NL');

        $subject = $this->getObjectManager()->get(UpdatePickupAddress::class);
        self::assertInstanceOf(UpdatePickupAddress::class, $subject);
        $subject->update($pickup);

        self::assertSame('Alex', $shipping->getFirstname());
        self::assertSame('Buyer', $shipping->getLastname());
        self::assertSame('Parcel Shop', $shipping->getCompany());
        self::assertSame('Amsterdam', $shipping->getCity());
        self::assertSame('1012AB', $shipping->getPostcode());
        self::assertSame('NL', $shipping->getCountryId());
        self::assertSame('Utrecht', $quote->getBillingAddress()->getCity());
        self::assertSame(0, $shipping->getSameAsBilling());
        self::assertSame(0, $shipping->getSaveInAddressBook());
    }

    public function testPickupAcceptsAnyAddressInterfaceImplementation(): void
    {
        $quote = $this->getCart();
        $shipping = $quote->getShippingAddress();
        $shipping->setFirstname('Alex')->setCity('Utrecht');

        $pickup = $this->createConfiguredMock(AddressInterface::class, [
            'getCompany' => 'Parcel Shop',
            'getStreet' => ['Damrak 1'],
            'getCity' => 'Amsterdam',
            'getPostcode' => '1012AB',
            'getCountryId' => 'NL',
        ]);

        $subject = $this->getObjectManager()->get(UpdatePickupAddress::class);
        self::assertInstanceOf(UpdatePickupAddress::class, $subject);
        $subject->update($pickup);

        self::assertSame('Alex', $shipping->getFirstname());
        self::assertSame('Parcel Shop', $shipping->getCompany());
        self::assertSame(['Damrak 1'], $shipping->getStreet());
        self::assertSame('Amsterdam', $shipping->getCity());
        self::assertSame('1012AB', $shipping->getPostcode());
        self::assertSame('NL', $shipping->getCountryId());
        self::assertSame(0, $shipping->getSameAsBilling());
    }
}
