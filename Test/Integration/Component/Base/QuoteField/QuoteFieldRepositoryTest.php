<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Component\Base\QuoteField;

use LokiCheckout\Core\Component\Base\QuoteField\QuoteFieldRepository;
use LokiCheckout\Core\Test\Fixture\CustomerFixture;
use LokiCheckout\Core\Test\Fixture\CustomerLoggedInFixture;
use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use Magento\Quote\Test\Fixture\GuestCart;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;

#[AppArea('frontend')]
final class QuoteFieldRepositoryTest extends LokiCheckoutTestCase
{
    #[DataFixture(GuestCart::class, as: 'cart')]
    public function testGuestEmailAcceptsScalarAndNullButIgnoresArrays(): void
    {
        $quote = $this->getCart();
        $repository = $this->getEmailRepository();

        $repository->saveValue('guest@example.com');
        self::assertSame('guest@example.com', $quote->getCustomerEmail());
        $repository->saveValue(['incorrect@example.com']);
        self::assertSame('guest@example.com', $repository->getValue());

        $repository->saveValue(null);
        self::assertNull($quote->getCustomerEmail());
        self::assertSame('', $repository->getValue());
    }

    #[DataFixture(GuestCart::class, as: 'cart')]
    #[DataFixture(CustomerFixture::class, ['email' => 'info@example.com'], as: 'customer')]
    #[DataFixture(CustomerLoggedInFixture::class, ['customer_id' => '$customer.id$'])]
    public function testHiddenEmailCannotBeChangedForLoggedInCustomer(): void
    {
        $quote = $this->getCart();
        $quote->setCustomerEmail('customer@example.com');
        $this->assertCustomerLoggedIn();
        $repository = $this->getEmailRepository();

        $repository->saveValue('different@example.com');

        self::assertSame('customer@example.com', $quote->getCustomerEmail());
    }

    private function getEmailRepository(): QuoteFieldRepository
    {
        $repository = $this->getCheckoutComponent('loki-checkout.customer.customer_email')->getRepository();
        self::assertInstanceOf(QuoteFieldRepository::class, $repository);

        return $repository;
    }
}
