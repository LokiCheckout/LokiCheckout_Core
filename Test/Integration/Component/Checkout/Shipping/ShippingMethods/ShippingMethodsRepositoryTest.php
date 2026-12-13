<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Component\Checkout\Shipping\ShippingMethods;

use LokiCheckout\Core\Component\Checkout\Shipping\ShippingMethods\ShippingMethodsRepository;
use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use LokiCheckout\Core\Test\Integration\Trait\SaveShippingAddressValues;
use LokiCheckout\Core\Util\Checkout\UpdateShippingMethod;
use LokiCheckout\Core\ViewModel\CheckoutState;
use Magento\Catalog\Test\Fixture\Product;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Test\Fixture\AddProductToCart;
use Magento\Quote\Test\Fixture\GuestCart;
use Magento\Store\Model\ScopeInterface;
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

    #[
        ConfigFixture('carriers/flatrate/type', 'O', 'store', 'default'),
        ConfigFixture('carriers/flatrate/price', 5, 'store', 'default'),
    ]
    public function testListingMethodsKeepsShippingAmountAndTotalsInSync(): void
    {
        $this->saveShippingAddressValues();
        $quote = $this->getObjectManager()->get(CartRepositoryInterface::class)->getActive($this->getQuote()->getId());
        $this->getObjectManager()->get(CheckoutState::class)->setQuote($quote);
        $quote->getShippingAddress()->setShippingMethod('flatrate_flatrate')->setCollectShippingRates(true);
        $quote->setTotalsCollectedFlag(false);
        $quote->collectTotals();
        $this->getObjectManager()->get(CheckoutState::class)->saveQuote($quote);
        self::assertEquals(5, (float)$quote->getShippingAddress()->getShippingAmount());

        $this->getObjectManager()->get(MutableScopeConfigInterface::class)
            ->setValue('carriers/flatrate/price', 7, ScopeInterface::SCOPE_STORE, 'default');

        self::assertArrayHasKey('flatrate_flatrate', $this->getRepository()->getShippingMethods());

        $shippingAddress = $this->getQuote()->getShippingAddress();
        self::assertEquals(7, (float)$shippingAddress->getShippingAmount());
        self::assertEquals(
            (float)$shippingAddress->getSubtotal() + (float)$shippingAddress->getShippingAmount(),
            (float)$shippingAddress->getGrandTotal()
        );
    }

    #[
        ConfigFixture('loki_checkout/shipping/select_default_shipping_method', 1, 'store', 'default'),
        ConfigFixture('carriers/flatrate/type', 'O', 'store', 'default'),
        ConfigFixture('carriers/flatrate/price', 5, 'store', 'default'),
        ConfigFixture('carriers/freeshipping/active', 1, 'store', 'default'),
        ConfigFixture('carriers/freeshipping/free_shipping_subtotal', 0, 'store', 'default'),
        ConfigFixture('carriers/freeshipping/sallowspecific', 1, 'store', 'default'),
        ConfigFixture('carriers/freeshipping/specificcountry', 'NL', 'store', 'default'),
    ]
    public function testDestinationChangePersistsReplacementRateAndTotals(): void
    {
        $this->saveShippingAddressValues();
        $quote = $this->getQuote();
        $address = $quote->getShippingAddress();
        $this->getObjectManager()->get(UpdateShippingMethod::class)->execute('freeshipping_freeshipping');
        self::assertNotFalse($address->getShippingRateByCode('freeshipping_freeshipping'));
        self::assertSame(0.0, (float)$address->getShippingAmount());
        $initialTotal = (float)$quote->getGrandTotal();

        $address->setCountryId('BE')->setPostcode('1000')->setCity('Brussels')->setCollectShippingRates(true);
        $quote->setTotalsCollectedFlag(false);
        $this->getObjectManager()->get(CheckoutState::class)->saveQuote($quote);
        $repository = $this->getRepository();
        self::assertArrayNotHasKey('freeshipping_freeshipping', $repository->getShippingMethods());
        self::assertSame('flatrate_flatrate', $repository->getValue());

        $saved = $this->getObjectManager()->create(CartRepositoryInterface::class)->getActive($quote->getId());
        $destination = $saved->getShippingAddress();
        self::assertSame('BE', $destination->getCountryId());
        self::assertSame('1000', $destination->getPostcode());
        self::assertSame('flatrate_flatrate', $destination->getShippingMethod());
        self::assertSame(5.0, (float)$destination->getShippingAmount());
        self::assertSame($initialTotal + 5.0, (float)$saved->getGrandTotal());
    }

    private function getRepository(): ShippingMethodsRepository
    {
        $repository = $this->getComponentRepository('loki-checkout.shipping.methods');
        self::assertInstanceOf(ShippingMethodsRepository::class, $repository);

        return $repository;
    }
}
