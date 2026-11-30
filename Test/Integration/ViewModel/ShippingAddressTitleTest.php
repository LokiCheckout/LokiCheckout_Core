<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\ViewModel;

use LokiCheckout\Core\Shipment\ShippingAddressResolverListing;
use LokiCheckout\Core\Test\Fixture\CustomerFixture;
use LokiCheckout\Core\Test\Fixture\CustomerLoggedInFixture;
use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use LokiCheckout\Core\ViewModel\ShippingAddressTitle;
use Magento\Framework\View\Element\Template;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\ObjectManager;

#[AppArea('frontend')]
final class ShippingAddressTitleTest extends LokiCheckoutTestCase
{
    public function testGuestTitleUsesDefaultAndBlockOverride(): void
    {
        $block = $this->getObjectManager()->create(Template::class);
        $title = $this->getObjectManager()->get(ShippingAddressTitle::class);
        self::assertInstanceOf(Template::class, $block);
        self::assertInstanceOf(ShippingAddressTitle::class, $title);

        self::assertSame('Enter your Shipping Address', $title->getTitle($block));
        $block->setData('default_title', 'Delivery details');
        self::assertSame('Delivery details', $title->getTitle($block));
    }

    #[DataFixture(CustomerFixture::class, ['email' => 'info@example.com'], as: 'customer')]
    #[DataFixture(CustomerLoggedInFixture::class, ['customer_id' => '$customer.id$'])]
    public function testPickupTitleTakesPrecedenceOverLoggedInCustomerTitle(): void
    {
        /** @var ObjectManager $objectManager */
        $objectManager = ObjectManager::getInstance();
        $block = $objectManager->create(Template::class);
        $title = $objectManager->create(ShippingAddressTitle::class);
        self::assertInstanceOf(Template::class, $block);
        self::assertInstanceOf(ShippingAddressTitle::class, $title);
        $this->assertCustomerLoggedIn();
        self::assertSame('Enter a New Address', $title->getTitle($block));
        $block->setData('customer_new_address_title', 'New delivery address');
        self::assertSame('New delivery address', $title->getTitle($block));

        $resolver = $this->createStub(ShippingAddressResolverListing::class);
        $resolver->method('resolves')->willReturn(true);
        $objectManager->addSharedInstance($resolver, ShippingAddressResolverListing::class);
        try {
            $pickup = $objectManager->create(ShippingAddressTitle::class);
            self::assertInstanceOf(ShippingAddressTitle::class, $pickup);
            self::assertSame('Pickup Address', $pickup->getTitle($block));
            $block->setData('pickup_address_title', 'Collection location');
            self::assertSame('Collection location', $pickup->getTitle($block));
        } finally {
            $objectManager->removeSharedInstance(ShippingAddressResolverListing::class);
        }
    }
}
