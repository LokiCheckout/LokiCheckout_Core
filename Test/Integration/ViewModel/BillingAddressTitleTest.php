<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\ViewModel;

use LokiCheckout\Core\Test\Fixture\CustomerFixture;
use LokiCheckout\Core\Test\Fixture\CustomerLoggedInFixture;
use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use LokiCheckout\Core\ViewModel\BillingAddressTitle;
use Magento\Framework\View\Element\Template;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;

#[AppArea('frontend')]
final class BillingAddressTitleTest extends LokiCheckoutTestCase
{
    public function testGuestTitleUsesDefaultAndBlockOverride(): void
    {
        $block = $this->getObjectManager()->create(Template::class);
        $title = $this->getObjectManager()->get(BillingAddressTitle::class);
        self::assertInstanceOf(Template::class, $block);
        self::assertInstanceOf(BillingAddressTitle::class, $title);

        self::assertSame('Billing Address', $title->getTitle($block));
        $block->setData('default_title', 'Invoice details');
        self::assertSame('Invoice details', $title->getTitle($block));
    }

    #[DataFixture(CustomerFixture::class, ['email' => 'info@example.com'], as: 'customer')]
    #[DataFixture(CustomerLoggedInFixture::class, ['customer_id' => '$customer.id$'])]
    public function testCustomerTitleUsesNewAddressTextAndNotGuestOverride(): void
    {
        $block = $this->getObjectManager()->create(Template::class);
        $title = $this->getObjectManager()->get(BillingAddressTitle::class);
        self::assertInstanceOf(Template::class, $block);
        self::assertInstanceOf(BillingAddressTitle::class, $title);
        $block->setData('default_title', 'Invoice details');

        $this->assertCustomerLoggedIn();
        self::assertSame('Enter a New Address', $title->getTitle($block));
        $block->setData('customer_new_address_title', 'New invoice address');
        self::assertSame('New invoice address', $title->getTitle($block));
    }
}
