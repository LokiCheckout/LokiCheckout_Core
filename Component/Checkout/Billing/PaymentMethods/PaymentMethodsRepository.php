<?php declare(strict_types=1);

namespace LokiCheckout\Core\Component\Checkout\Billing\PaymentMethods;

use Magento\Checkout\Api\Exception\PaymentProcessingRateLimitExceededException;
use Magento\Checkout\Api\PaymentSavingRateLimiterInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\InvalidArgumentException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Payment\Model\Checks\ZeroTotal;
use Magento\Payment\Model\Method\Free;
use Magento\Quote\Api\Data\PaymentInterfaceFactory;
use Magento\Quote\Api\PaymentMethodManagementInterface;
use Magento\Quote\Model\Quote;
use Loki\Components\Component\ComponentRepository;

/**
 * @method PaymentMethodsContext getContext()
 */
class PaymentMethodsRepository extends ComponentRepository
{
    private ?string $defaultPaymentMethod = null;

    private ?array $paymentMethods = null;

    private ?array $paymentMethodsQuoteState = null;

    public function __construct(
        private PaymentMethodManagementInterface $paymentMethodManagement,
        private PaymentInterfaceFactory $paymentFactory,
        private readonly ManagerInterface $eventManager,
        private PaymentSavingRateLimiterInterface $paymentRateLimiter,
        private readonly ZeroTotal $zeroTotal,
    ) {
    }

    public function getPaymentMethods(): array
    {
        $quote = $this->getQuote();
        $this->refreshPaymentMethodsQuoteState($quote);
        if ($this->paymentMethods !== null) {
            return $this->paymentMethods;
        }

        $paymentMethods = $this->getContext()->getPaymentMethodManagement()->getList($quote->getId());

        $applicablePaymentMethods = array_values(array_filter(
            $paymentMethods,
            fn ($paymentMethod) => $this->zeroTotal->isApplicable($paymentMethod, $quote)
        ));

        $this->paymentMethods = $applicablePaymentMethods !== [] ? $applicablePaymentMethods : $paymentMethods;

        return $this->paymentMethods;
    }

    public function getDefaultPayment(): string
    {
        $this->refreshPaymentMethodsQuoteState($this->getQuote());

        return $this->defaultPaymentMethod ??= $this->resolveDefaultPayment();
    }

    private function refreshPaymentMethodsQuoteState(Quote $quote): void
    {
        $quoteState = [$quote->getId(), (float)$quote->getGrandTotal(), (float)$quote->getBaseGrandTotal()];
        if ($this->paymentMethodsQuoteState !== $quoteState) {
            $this->invalidatePaymentMethods();
            $this->paymentMethodsQuoteState = $quoteState;
        }
    }

    private function invalidatePaymentMethods(): void
    {
        $this->paymentMethods = null;
        $this->defaultPaymentMethod = null;
    }

    private function resolveDefaultPayment(): string
    {
        $paymentMethods = $this->getPaymentMethods();
        if ($paymentMethods === []) {
            return '';
        }

        if ($this->isZeroTotal()) {
            foreach ($paymentMethods as $paymentMethod) {
                if ($paymentMethod->getCode() === Free::PAYMENT_METHOD_FREE_CODE) {
                    return Free::PAYMENT_METHOD_FREE_CODE;
                }
            }

            return '';
        }

        if (false === $this->getContext()->getModuleConfig()->selectDefaultPaymentMethod()) {
            return '';
        }

        $firstPaymentMethod = array_shift($paymentMethods);

        return (string)$firstPaymentMethod->getCode();
    }

    private function isZeroTotal(): bool
    {
        return (float)$this->getQuote()->getBaseGrandTotal() < 0.0001;
    }

    public function getValue(): mixed
    {
        $quote = $this->getQuote();
        $currentPaymentMethod = (string)$quote->getPayment()->getMethod();

        $sanitizedPaymentMethod = $this->sanitizePaymentMethod($currentPaymentMethod);
        if ($currentPaymentMethod !== $sanitizedPaymentMethod) {
            $this->persistPaymentMethod($sanitizedPaymentMethod);
        }

        return $sanitizedPaymentMethod;
    }

    public function saveValue(mixed $value): void
    {
        try {
            $this->paymentRateLimiter->limit();
        } catch (PaymentProcessingRateLimitExceededException $exception) {
            $this->getContext()->getCoreMessageManager()->addErrorMessage($exception->getMessage());
            return;
        }

        $this->persistPaymentMethod((string)$value);
    }

    private function persistPaymentMethod(string $value): void
    {
        if (!$this->isEmptyPaymentMethod($value) && false === $this->isPaymentMethodAvailable($value)) {
            $this->component->getLocalMessageRegistry()->addError('Method is not available');
            return;
        }

        $value = $this->sanitizePaymentMethod($value);
        $quote = $this->getQuote();

        if ($this->isEmptyPaymentMethod($value)) {
            try {
                $quote->setPaymentMethod($value);
                $quote->getPayment()->setMethod('');
                $quote->getPayment()->setAdditionalInformation([]);
                $this->getContext()->getCheckoutState()->saveQuote($quote);
            } finally {
                $this->invalidatePaymentMethods();
            }
            return;
        }

        if ($quote->getPayment()->getMethod() !== $value) {
            $quote->getPayment()->setAdditionalInformation([]);
            $quote->getPayment()->unsMethodInstance();
        }

        $payment = $this->paymentFactory->create();
        $payment->setMethod($value);

        try {
            $this->paymentMethodManagement->set($quote->getId(), $payment);
        } catch (LocalizedException $exception) {
            $this->component->getLocalMessageRegistry()->addError($exception->getMessage());
            return;
        } finally {
            $this->invalidatePaymentMethods();
        }

        $this->eventManager->dispatch('loki_checkout_payment_method_update', [
            'method' => $value
        ]);
    }

    protected function getPaymentMethodByCode(string $code): \Magento\Payment\Model\MethodInterface
    {
        foreach ($this->getPaymentMethods() as $paymentMethod) {
            if ($paymentMethod->getCode() === $code) {
                return $paymentMethod;
            }
        }

        throw new InvalidArgumentException(__('Payment method "%1" does not exist.', $code));
    }

    protected function getQuote(): Quote
    {
        return $this->getContext()->getCheckoutState()->getQuote();
    }

    protected function sanitizePaymentMethod(string $paymentMethod): string
    {
        if ($this->isEmptyPaymentMethod($paymentMethod)) {
            return $this->getDefaultPayment();
        }

        if (false === $this->isPaymentMethodAvailable($paymentMethod)) {
            return $this->getDefaultPayment();
        }

        return $paymentMethod;
    }

    protected function isPaymentMethodAvailable(string $code): bool
    {
        foreach ($this->getPaymentMethods() as $paymentMethod) {
            if ($paymentMethod->getCode() === $code) {
                return $paymentMethod->isAvailable($this->getContext()->getCheckoutState()->getQuote());
            }
        }

        return false;
    }

    private function isEmptyPaymentMethod(string $paymentMethod): bool
    {
        return $paymentMethod === '' || $paymentMethod === '0';
    }
}
