<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Component\Base\AddressField;

use LokiCheckout\Core\Component\Base\AddressField\AddressFieldRepository;
use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use Magento\Framework\Event\Manager;
use Magento\Quote\Test\Fixture\GuestCart;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\ObjectManager;

#[AppArea('frontend')]
#[DataFixture(GuestCart::class, as: 'cart')]
#[ConfigFixture('loki_checkout/fields/enable_same_as_billing', 0, 'store', 'default')]
final class AddressFieldRepositoryTest extends LokiCheckoutTestCase
{
    public function testDispatchesAddressTypeAndUpdatedAddressOnlyForChanges(): void
    {
        $quote = $this->getCart();
        /** @var ObjectManager $objectManager */
        $objectManager = ObjectManager::getInstance();
        $eventManager = $objectManager->get(Manager::class);
        self::assertInstanceOf(Manager::class, $eventManager);
        $events = [];
        $spy = $this->createStub(Manager::class);
        $spy->method('dispatch')->willReturnCallback(
            static function (string $name, array $data = []) use ($eventManager, &$events): void {
                if ($name === 'loki_checkout_address_field_set_after') {
                    $events[] = $data;
                }

                $eventManager->dispatch($name, $data);
            }
        );
        $objectManager->addSharedInstance($spy, Manager::class);
        try {
            $shipping = $quote->getShippingAddress();
            $billing = $quote->getBillingAddress();
            $shipping->setCity('Utrecht');
            $billing->setCity('Rotterdam');
            $shippingRepository = $this->getComponentRepository('loki-checkout.shipping.address.city');
            $billingRepository = $this->getComponentRepository('loki-checkout.billing.address.city');
            self::assertInstanceOf(AddressFieldRepository::class, $shippingRepository);
            self::assertInstanceOf(AddressFieldRepository::class, $billingRepository);

            $shippingRepository->saveValue(null);
            $shippingRepository->saveValue('Utrecht');
            self::assertSame([], $events);

            $shippingRepository->saveValue('Amsterdam');
            $billingRepository->saveValue('Delft');

            self::assertSame('Amsterdam', $shipping->getCity());
            self::assertSame('Delft', $billing->getCity());
            self::assertSame([
                [
                    'field_name' => 'city', 'value' => 'Amsterdam', 'address' => $shipping,
                    'address_type' => 'shipping', 'quote' => $quote,
                ],
                [
                    'field_name' => 'city', 'value' => 'Delft', 'address' => $billing,
                    'address_type' => 'billing', 'quote' => $quote,
                ],
            ], $events);
        } finally {
            $objectManager->removeSharedInstance(Manager::class);
        }
    }
}
