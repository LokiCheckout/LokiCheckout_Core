<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Component\Checkout\Other\Recaptcha;

use Loki\Components\Util\Controller\RepositoryDispatcher;
use LokiCheckout\Core\Recaptcha\Guard;
use LokiCheckout\Core\Recaptcha\TokenValidator;
use LokiCheckout\Core\Recaptcha\ValidationResult;
use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use Magento\Catalog\Test\Fixture\Product;
use Magento\Quote\Test\Fixture\AddProductToCart;
use Magento\Quote\Test\Fixture\GuestCart;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\Attributes\DataProvider;

#[AppIsolation(true)]
#[AppArea('frontend')]
#[DataFixture(Product::class, as: 'product')]
#[DataFixture(GuestCart::class, as: 'cart')]
#[DataFixture(AddProductToCart::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$'])]
final class RecaptchaTokenTest extends LokiCheckoutTestCase
{
    public static function forms(): array
    {
        return [
            'place order' => ['loki-checkout.recaptcha.place-order', 'place_order'],
            'newsletter' => ['loki-checkout.newsletter.recaptcha', 'newsletter'],
            'login' => ['loki-checkout.login.form.recaptcha', 'customer_login'],
            'coupon' => ['loki-checkout.sidebar.coupon_code.recaptcha', 'coupon_code'],
        ];
    }

    #[DataProvider('forms')]
    #[Config('newsletter/general/active', '1')]
    #[Config('recaptcha_frontend/type_for/place_order', 'recaptcha', 'store', 'default')]
    #[Config('recaptcha_frontend/type_for/newsletter', 'recaptcha', 'store', 'default')]
    #[Config('recaptcha_frontend/type_for/customer_login', 'recaptcha', 'store', 'default')]
    #[Config('recaptcha_frontend/type_for/coupon_code', 'recaptcha', 'store', 'default')]
    #[Config('recaptcha_frontend/type_recaptcha/public_key', 'site-key', 'website', 'base')]
    #[Config('recaptcha_frontend/type_recaptcha/private_key', 'secret-key', 'website', 'base')]
    public function testTokenDispatch(string $blockName, string $formId): void
    {
        $token = str_repeat('a', 2048);
        $verifier = $this->createMock(TokenValidator::class);
        $verifier->expects($this->exactly(2))->method('validate')->with($token, $formId)
            ->willReturn(new ValidationResult(true), new ValidationResult(false, 'Token rejected'));

        /** @var ObjectManager $objectManager */
        $objectManager = ObjectManager::getInstance();
        $objectManager->addSharedInstance($verifier, TokenValidator::class);
        try {
            $this->getCart();
            $component = $this->getCheckoutComponent($blockName);
            $dispatcher = $objectManager->get(RepositoryDispatcher::class);
            $guard = $objectManager->get(Guard::class);
            $this->setAsAjaxRequest();

            $dispatcher->dispatch($component, $token);
            $this->assertComponentHasNoErrors($component);
            $this->assertTrue($guard->isPassed($formId));

            $dispatcher->dispatch($component, $token);
            $this->assertComponentHasError($component, 'Token rejected');
            $this->assertFalse($guard->isPassed($formId));
            $component->getLocalMessageRegistry()->clearMessages();

            $dispatcher->dispatch($component, str_repeat('a', 16385));
            $this->assertComponentHasError($component, 'Value should have no more than 16384 characters');
            $this->assertFalse($guard->isPassed($formId));
        } finally {
            $objectManager->removeSharedInstance(TokenValidator::class);
        }
    }
}
