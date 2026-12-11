<?php declare(strict_types=1);

namespace LokiCheckout\Core\Component\Customer\LoginForm;

use Loki\Components\Component\ComponentRepository;
use LokiCheckout\Core\Component\Base\Generic\CheckoutContext;
use LokiCheckout\Core\Recaptcha\Config as RecaptchaConfig;
use LokiCheckout\Core\Recaptcha\FormId;
use LokiCheckout\Core\Recaptcha\Guard;
use LokiCheckout\Core\Util\LoginCustomer;
use LokiCheckout\Core\ViewModel\CheckoutState;
use Magento\Customer\Model\Session as CustomerSession;

/**
 * @method CheckoutContext getContext()
 */
class LoginFormRepository extends ComponentRepository
{
    private const MAX_EMAIL_LENGTH = 254;
    private const MAX_PASSWORD_LENGTH = 256;

    public function __construct(
        private readonly CheckoutState $checkoutState,
        private readonly LoginCustomer $loginCustomer,
        private readonly Guard $recaptchaGuard,
        private readonly RecaptchaConfig $recaptchaConfig,
    ) {
    }

    public function getValue(): mixed
    {
        return $this->getCustomerSession()->isLoggedIn();
    }

    public function saveValue(mixed $value): void
    {
        if (false === is_array($value)) {
            return;
        }

        $email = $value['email'] ?? null;
        $password = $value['password'] ?? null;
        if (false === is_string($email) || false === is_string($password)) {
            return;
        }

        if (strlen($email) > self::MAX_EMAIL_LENGTH || strlen($password) > self::MAX_PASSWORD_LENGTH) {
            return;
        }

        if (false === $this->recaptchaGuard->assertPassed(FormId::CUSTOMER_LOGIN)) {
            $this->getLocalMessageRegistry()->addError($this->recaptchaConfig->getValidationFailureMessage());

            return;
        }

        $this->loginCustomer->execute($email, $password);

        // @todo: Prevent reloading all targets in case of an error
    }

    private function getCustomerSession(): CustomerSession
    {
        return $this->checkoutState->getCustomerSession();
    }
}
