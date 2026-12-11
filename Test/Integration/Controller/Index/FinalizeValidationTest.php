<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Controller\Index;

use LokiCheckout\Core\Controller\Index\Finalize;
use LokiCheckout\Core\Step\FinalStep\FinalizeToken;
use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Message\MessageInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use Magento\TestFramework\Fixture\DataFixture;

#[
    DataFixture(ProductFixture::class, ['price' => 10], as: 'product'),
    DataFixture(GuestCartFixture::class, as: 'cart'),
    DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
    AppArea('frontend'),
]
final class FinalizeValidationTest extends LokiCheckoutTestCase
{
    #[ConfigFixture('loki_checkout/general/enable', 1, 'store', 'default')]
    #[ConfigFixture('carriers/flatrate/active', 1, 'store', 'default')]
    #[ConfigFixture('payment/checkmo/active', 1, 'store', 'default')]
    public function testCompleteQuoteIsSubmitted(): void
    {
        $cart = $this->getCart();
        $this->prepareQuote();

        $result = $this->executeFinalize();

        $this->assertInstanceOf(Redirect::class, $result);

        $quote = $this->getObjectManager()->get(CartRepositoryInterface::class)->get((int)$cart->getId());
        $this->assertFalse((bool)$quote->getIsActive(), 'Quote was not converted into an order');
    }

    #[ConfigFixture('loki_checkout/general/enable', 1, 'store', 'default')]
    #[ConfigFixture('carriers/flatrate/active', 1, 'store', 'default')]
    #[ConfigFixture('payment/checkmo/active', 1, 'store', 'default')]
    public function testIncompleteQuoteIsNotSubmitted(): void
    {
        $cart = $this->getCart();

        $result = $this->executeFinalize();

        $this->assertInstanceOf(Redirect::class, $result);

        $messageManager = $this->getObjectManager()->get(ManagerInterface::class);
        $errors = $messageManager->getMessages()->getItemsByType(MessageInterface::TYPE_ERROR);
        $this->assertNotEmpty($errors);
        foreach ($errors as $error) {
            $this->assertStringNotContainsString(
                'An error occurred while placing the order',
                (string)$error->getText(),
                'The quote was submitted instead of being validated first'
            );
        }

        $quote = $this->getObjectManager()->get(CartRepositoryInterface::class)->get((int)$cart->getId());
        $this->assertTrue((bool)$quote->getIsActive(), 'Quote was converted into an order');
        $this->assertEmpty($quote->getReservedOrderId());
    }

    private function executeFinalize(): ResultInterface
    {
        $token = $this->getObjectManager()->get(FinalizeToken::class)->getToken();
        $request = $this->getObjectManager()->get(RequestInterface::class);
        $request->setParam(FinalizeToken::PARAM_NAME, $token);

        $subject = $this->getObjectManager()->create(Finalize::class, ['request' => $request]);

        return $subject->execute();
    }

    private function prepareQuote(): void
    {
        $quote = $this->getQuote();
        $addressData = [
            'firstname' => 'Jane',
            'lastname' => 'Doe',
            'street' => ['Testing Street 12'],
            'city' => 'Amsterdam',
            'postcode' => '1111AA',
            'country_id' => 'NL',
            'telephone' => '0123456789',
            'email' => 'janedoe@example.org',
        ];

        $quote->getBillingAddress()->addData($addressData);
        $shippingAddress = $quote->getShippingAddress();
        $shippingAddress->addData($addressData);
        $shippingAddress->setShippingMethod('flatrate_flatrate');
        $shippingAddress->setCollectShippingRates(true);
        $shippingAddress->collectShippingRates();

        $quote->setCustomerEmail('janedoe@example.org');
        $quote->getPayment()->setMethod('checkmo');
        $quote->setTotalsCollectedFlag(false);
        $quote->collectTotals();

        $this->getObjectManager()->get(CartRepositoryInterface::class)->save($quote);
    }
}
