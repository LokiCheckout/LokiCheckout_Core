<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Component\Checkout\Shipping\ShippingMethods;

use LokiCheckout\Core\Component\Checkout\Shipping\ShippingMethods\ShippingMethodsRepository;
use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use LokiCheckout\Core\Test\Integration\Trait\SaveShippingAddressValues;
use Magento\Catalog\Test\Fixture\Product;
use Magento\Framework\Event\ManagerInterface;
use Magento\Quote\Test\Fixture\AddProductToCart;
use Magento\Quote\Test\Fixture\GuestCart;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\ObjectManager;

#[
    AppArea('frontend'),
    DataFixture(Product::class, as: 'product'),
    DataFixture(GuestCart::class, as: 'cart'),
    DataFixture(AddProductToCart::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
    ConfigFixture('carriers/flatrate/active', 1, 'store', 'default'),
]
final class ShippingMethodsRepositoryTest extends LokiCheckoutTestCase
{
    use SaveShippingAddressValues;

    #[ConfigFixture('loki_checkout/shipping/select_default_shipping_method', 1, 'store', 'default')]
    public function testInvalidStoredMethodFallsBackToDefaultAndDispatchesActualMethod(): void
    {
        $this->saveShippingAddressValues();
        $address = $this->getQuote()->getShippingAddress();
        $address->setShippingMethod('missing_service');

        /** @var ObjectManager $objectManager */
        $objectManager = ObjectManager::getInstance();
        $eventManager = $objectManager->get(ManagerInterface::class);
        self::assertInstanceOf(ManagerInterface::class, $eventManager);
        $updates = [];
        $spy = $this->createStub(ManagerInterface::class);
        $spy->method('dispatch')->willReturnCallback(
            static function (string $name, array $data = []) use ($eventManager, &$updates): void {
                if ($name === 'loki_checkout_shipping_method_update') {
                    $updates[] = $data;
                }

                $eventManager->dispatch($name, $data);
            }
        );
        $objectManager->addSharedInstance($spy, get_class($eventManager));
        try {
            $repository = $this->getRepository();
            self::assertSame('flatrate_flatrate', $repository->getValue());
            self::assertSame('flatrate_flatrate', $address->getShippingMethod());
            self::assertSame([['method' => 'flatrate_flatrate']], $updates);
        } finally {
            $objectManager->removeSharedInstance(get_class($eventManager));
        }
    }

    #[ConfigFixture('loki_checkout/shipping/select_default_shipping_method', 0, 'store', 'default')]
    public function testMultiCarrierExceptionIsRetainedWhileUnknownMethodIsCleared(): void
    {
        $this->saveShippingAddressValues();
        $address = $this->getQuote()->getShippingAddress();
        $repository = $this->getRepository();
        self::assertArrayNotHasKey('multicarrier_multicarrier', $repository->getShippingMethods());

        $repository->saveValue('multicarrier_multicarrier');
        self::assertSame('multicarrier_multicarrier', $repository->getValue());
        self::assertSame('multicarrier_multicarrier', $address->getShippingMethod());

        $repository->saveValue('missing_service');
        self::assertSame('', $address->getShippingMethod());
        self::assertSame('', $repository->getValue());
    }

    private function getRepository(): ShippingMethodsRepository
    {
        $repository = $this->getComponentRepository('loki-checkout.shipping.methods');
        self::assertInstanceOf(ShippingMethodsRepository::class, $repository);

        return $repository;
    }
}
