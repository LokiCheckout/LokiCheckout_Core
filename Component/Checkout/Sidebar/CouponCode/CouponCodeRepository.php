<?php declare(strict_types=1);

namespace LokiCheckout\Core\Component\Checkout\Sidebar\CouponCode;

use LokiCheckout\Core\Component\Base\Generic\CheckoutContext;
use Loki\Field\Component\Base\Field\FieldRepository;
use LokiCheckout\Core\Recaptcha\Config as RecaptchaConfig;
use LokiCheckout\Core\Recaptcha\FormId;
use LokiCheckout\Core\Recaptcha\Guard;
use Magento\Quote\Model\Quote;

/**
 * @method CheckoutContext getContext()
 */
class CouponCodeRepository extends FieldRepository
{
    public function __construct(
        private readonly Guard $recaptchaGuard,
        private readonly RecaptchaConfig $recaptchaConfig,
        private string $regex = '([^a-zA-Z0-9\-_]+)'
    ) {
    }

    public function getValue(): mixed
    {
        return $this->filter((string)$this->getContext()->getCheckoutState()->getQuote()->getCouponCode());
    }

    public function saveValue(mixed $value): void
    {
        if (false === is_array($value)) {
            return;
        }

        $task = $value['task'] ?? null;
        $code = $value['code'] ?? null;
        if (false === in_array($task, ['apply', 'remove'], true) || false === is_string($code)) {
            return;
        }

        $messageManager = $this->getContext()->getMessageManager();
        $quote = $this->getContext()->getCheckoutState()->getQuote();
        if ($task === 'apply') {
            if (false === $this->recaptchaGuard->assertPassed(FormId::COUPON_CODE)) {
                $this->getLocalMessageRegistry()->addError($this->recaptchaConfig->getValidationFailureMessage());

                return;
            }

            $couponCode = $this->filter($code);
            if (empty($couponCode)) {
                return;
            }

            $quote->setCouponCode($couponCode);
            $this->recollectTotals($quote);

            $actualCouponCode = $this->getValue();
            if ($couponCode !== $actualCouponCode) {
                $messageManager->addWarningMessage((string)__('Failed to apply coupon code'));
                return;
            }

            $messageManager->addSuccessMessage((string)__('Applied coupon code'));
            return;
        }

        if ($task === 'remove') {
            $quote->setCouponCode('');
            $this->recollectTotals($quote);
            $messageManager->addSuccessMessage((string)__('Removed coupon code'));
        }
    }

    private function recollectTotals(Quote $quote): void
    {
        $quote->getShippingAddress()->setCollectShippingRates(true);
        $quote->setTotalsCollectedFlag(false);
        $quote->collectTotals();
    }

    private function filter(string $couponCode): string
    {
        return preg_replace(
            '/'.$this->regex.'/',
            '',
            (string)$couponCode
        );
    }
}

