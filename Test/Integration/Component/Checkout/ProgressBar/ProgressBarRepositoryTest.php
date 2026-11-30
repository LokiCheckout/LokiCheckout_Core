<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Component\Checkout\ProgressBar;

use LokiCheckout\Core\Component\Checkout\ProgressBar\ProgressBarRepository;
use LokiCheckout\Core\Exception\UnknownStepException;
use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use LokiCheckout\Core\ViewModel\CheckoutState;
use Magento\Catalog\Test\Fixture\Product;
use Magento\Quote\Test\Fixture\AddProductToCart;
use Magento\Quote\Test\Fixture\GuestCart;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use Magento\TestFramework\Fixture\DataFixture;

#[
    AppArea('frontend'),
    DataFixture(Product::class, as: 'product'),
    DataFixture(GuestCart::class, as: 'cart'),
    DataFixture(AddProductToCart::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
    ConfigFixture('loki_checkout/general/theme', 'default', 'store', 'default'),
]
final class ProgressBarRepositoryTest extends LokiCheckoutTestCase
{
    public function testSelectionIsReflectedInRepositoryAndCheckoutSession(): void
    {
        $this->getCart();
        $repository = $this->getCheckoutComponent('loki-checkout.progressbar')->getRepository();
        self::assertInstanceOf(ProgressBarRepository::class, $repository);
        self::assertSame('shipping', $repository->getValue());

        $checkoutState = $this->getObjectManager()->get(CheckoutState::class);
        self::assertInstanceOf(CheckoutState::class, $checkoutState);
        $session = $checkoutState->getCheckoutSession();
        $repository->saveValue('shipping');
        self::assertSame('shipping', $session->getCurrentStep());
        self::assertSame('shipping', $repository->getValue());

        $this->expectException(UnknownStepException::class);
        $repository->saveValue('missing-step');
    }
}
