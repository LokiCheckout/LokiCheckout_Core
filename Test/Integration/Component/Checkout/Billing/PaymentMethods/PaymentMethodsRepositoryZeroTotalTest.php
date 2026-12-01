<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Component\Checkout\Billing\PaymentMethods;

use LokiCheckout\Core\Component\Checkout\Billing\PaymentMethods\PaymentMethodsRepository;
use LokiCheckout\Core\Component\Checkout\Step\BillingStep\BillingStepViewModel;
use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use Loki\Components\Component\ComponentInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Test\Fixture\Virtual as VirtualProductFixture;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Payment;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

#[DbIsolation(true)]
#[AppArea('frontend')]
final class PaymentMethodsRepositoryZeroTotalTest extends LokiCheckoutTestCase
{
    #[ConfigFixture('payment/free/active', 1, 'store', 'default')]
    #[ConfigFixture('payment/checkmo/active', 1, 'store', 'default')]
    #[ConfigFixture('loki_checkout/billing/select_default_payment_method', 0, 'store', 'default')]
    #[DataFixture(VirtualProductFixture::class, ['price' => 0], as: 'product')]
    #[DataFixture(GuestCartFixture::class, as: 'cart')]
    #[DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$'])]
    public function testFreeVirtualProductAutoSelectsFreePaymentMethod(): void
    {
        $repository = $this->getRepository();
        $this->assertTrue($this->getQuote()->isVirtual());
        $this->assertEquals(0, $this->getQuote()->getGrandTotal());

        $this->assertSame(['free'], $this->getPaymentMethodCodes($repository));
        $this->assertSame('free', $repository->getValue());
        $this->assertSame('free', $this->getPersistedPayment()->getMethod());
    }

    #[ConfigFixture('payment/free/active', 0, 'store', 'default')]
    #[ConfigFixture('payment/checkmo/active', 1, 'store', 'default')]
    #[ConfigFixture('loki_checkout/billing/select_default_payment_method', 1, 'store', 'default')]
    #[DataFixture(VirtualProductFixture::class, ['price' => 0], as: 'product')]
    #[DataFixture(GuestCartFixture::class, as: 'cart')]
    #[DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$'])]
    public function testZeroTotalWithoutFreeMethodDoesNotAutoSelectAnotherMethod(): void
    {
        $repository = $this->getRepository();

        $this->assertSame('', $repository->getDefaultPayment());
        $this->assertSame('', $repository->getValue());
        $this->assertEmpty($this->getPersistedPayment()->getMethod());
    }

    #[ConfigFixture('payment/free/active', 0, 'store', 'default')]
    #[ConfigFixture('payment/checkmo/active', 1, 'store', 'default')]
    #[DataFixture(VirtualProductFixture::class, ['price' => 0], as: 'product')]
    #[DataFixture(GuestCartFixture::class, as: 'cart')]
    #[DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$'])]
    public function testSavingNonFreeMethodForZeroTotalAddsLocalError(): void
    {
        $component = $this->getMethodsComponent();

        $component->getRepository()->saveValue('checkmo');

        $this->assertEmpty($this->getPersistedPayment()->getMethod());
        $this->assertTrue($component->getLocalMessageRegistry()->hasMessages());
    }

    #[ConfigFixture('payment/free/active', 1, 'store', 'default')]
    #[ConfigFixture('payment/checkmo/active', 1, 'store', 'default')]
    #[DataFixture(VirtualProductFixture::class, ['price' => 10], as: 'product')]
    #[DataFixture(GuestCartFixture::class, as: 'cart')]
    #[DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$'])]
    public function testFreeMethodIsRejectedForPaidQuote(): void
    {
        $repository = $this->getRepository();

        $this->assertNotContains('free', $this->getPaymentMethodCodes($repository));

        $repository->saveValue('free');

        $this->assertNotSame('free', $this->getPersistedPayment()->getMethod());
    }

    #[ConfigFixture('payment/free/active', 1, 'store', 'default')]
    #[ConfigFixture('payment/checkmo/active', 1, 'store', 'default')]
    #[ConfigFixture('loki_checkout/billing/select_default_payment_method', 1, 'store', 'default')]
    #[DataFixture(VirtualProductFixture::class, ['price' => 0], as: 'product')]
    #[DataFixture(VirtualProductFixture::class, ['price' => 10], as: 'paid_product')]
    #[DataFixture(GuestCartFixture::class, as: 'cart')]
    #[DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$'])]
    public function testDefaultPaymentFollowsGrandTotalChanges(): void
    {
        $repository = $this->getRepository();
        $this->assertSame('free', $repository->getDefaultPayment());

        $quote = $this->getQuote();
        $paidProduct = $this->getObjectManager()->get(ProductRepositoryInterface::class)
            ->get($this->fixtures->get('paid_product')->getSku());
        $quote->addProduct($paidProduct, 1);
        $quote->setTotalsCollectedFlag(false)->collectTotals();
        $this->getObjectManager()->get(CartRepositoryInterface::class)->save($quote);

        $this->assertGreaterThan(0, $quote->getGrandTotal());
        $defaultPayment = $repository->getDefaultPayment();
        $this->assertNotSame('free', $defaultPayment);
        $this->assertContains($defaultPayment, $this->getPaymentMethodCodes($repository));
    }

    #[ConfigFixture('payment/free/active', 1, 'store', 'default')]
    #[DataFixture(VirtualProductFixture::class, ['price' => 0], as: 'product')]
    #[DataFixture(GuestCartFixture::class, as: 'cart')]
    #[DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$'])]
    public function testBillingStepLabelIsReviewForZeroTotal(): void
    {
        $this->getCart();
        $viewModel = $this->getCheckoutComponent('loki-checkout.steps.billing')->getViewModel();

        $this->assertInstanceOf(BillingStepViewModel::class, $viewModel);
        $this->assertSame('Review', $viewModel->getLabel());
        $this->assertTrue($viewModel->isAccessable());
    }

    private function getMethodsComponent(): ComponentInterface
    {
        $this->getCart();

        return $this->getCheckoutComponent('loki-checkout.payment.methods');
    }

    private function getRepository(): PaymentMethodsRepository
    {
        $repository = $this->getMethodsComponent()->getRepository();
        $this->assertInstanceOf(PaymentMethodsRepository::class, $repository);

        return $repository;
    }

    private function getPaymentMethodCodes(PaymentMethodsRepository $repository): array
    {
        return array_map(
            fn ($paymentMethod) => $paymentMethod->getCode(),
            $repository->getPaymentMethods()
        );
    }

    private function getPersistedPayment(): Payment
    {
        $quote = $this->getObjectManager()->create(Quote::class);
        $quote->loadByIdWithoutStore((int)$this->getCart()->getId());

        return $quote->getPayment();
    }
}
