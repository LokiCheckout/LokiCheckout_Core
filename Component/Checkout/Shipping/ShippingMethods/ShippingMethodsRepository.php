<?php declare(strict_types=1);

namespace LokiCheckout\Core\Component\Checkout\Shipping\ShippingMethods;

use LokiCheckout\Core\Util\Checkout\UpdateShippingMethod;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Exception\StateException;
use Magento\Quote\Api\Data\ShippingMethodInterface;
use Magento\Quote\Model\Quote;
use Loki\Components\Component\ComponentRepository;

/**
 * @method ShippingMethodsContext getContext()
 */
class ShippingMethodsRepository extends ComponentRepository
{
    private string $currentShippingMethod = '';
    private ?array $shippingMethods = null;
    private string $shippingMethodsKey = '';

    public function __construct(
        private readonly UpdateShippingMethod $updateShippingMethod,
        private readonly ManagerInterface $eventManager,
    ) {
    }

    /**
     * @return ShippingMethodInterface[]
     */
    public function getShippingMethods(): array
    {
        $quote = $this->getContext()->getCheckoutState()->getQuote();
        $shippingAddress = $quote->getShippingAddress();

        $key = implode('|', [
            (string)$quote->getId(),
            (string)$shippingAddress->getCountryId(),
            (string)$shippingAddress->getPostcode(),
            (string)$quote->getItemsCount(),
        ]);
        if ($this->shippingMethods !== null && $this->shippingMethodsKey === $key) {
            return $this->shippingMethods;
        }

        $this->shippingMethodsKey = $key;
        $this->shippingMethods = $this->loadShippingMethods($quote);

        return $this->shippingMethods;
    }

    /**
     * @return ShippingMethodInterface[]
     */
    private function loadShippingMethods(Quote $quote): array
    {
        if ($quote->isVirtual() || 0 == $quote->getItemsCount()) {
            return [];
        }

        $shippingAddress = $quote->getShippingAddress();
        if (!$shippingAddress->getCountryId()) {
            return [];
        }

        $shippingAddress->setCollectShippingRates(true);
        $quote->collectTotals();
        $shippingAmount = (float)$shippingAddress->getBaseShippingAmount();

        try {
            $availableMethods = $this->getContext()->getShippingMethodManagement()->getList($quote->getId());
        } catch (StateException|NoSuchEntityException $e) {
            $this->getGlobalMessageRegistry()->addError($e->getMessage());
            return [];
        }

        // Requesting the rates resets the shipping amount to the plain rate price, dropping fees of total collectors
        if ($shippingAmount !== (float)$shippingAddress->getBaseShippingAmount()) {
            $quote->setTotalsCollectedFlag(false);
            $quote->collectTotals();
        }

        $methodCodes = [];
        $selectableCodes = [];
        foreach ($availableMethods as $index => $shippingMethod) {
            $methodCodes[$index] = $shippingMethod->getCarrierCode() . '_' . $shippingMethod->getMethodCode();
            if ($shippingMethod->getAvailable() !== false) {
                $selectableCodes[$methodCodes[$index]] = true;
            }
        }

        $shippingMethods = [];
        foreach ($availableMethods as $index => $shippingMethod) {
            $shippingMethodCode = $methodCodes[$index];
            if ($shippingMethod->getAvailable() === false
                && (isset($shippingMethods[$shippingMethodCode]) || isset($selectableCodes[$shippingMethodCode]))
            ) {
                $shippingMethods[] = $shippingMethod;
                continue;
            }

            $shippingMethods[$shippingMethodCode] = $shippingMethod;
        }

        return $shippingMethods;
    }

    public function getValue(): mixed
    {
        if (strlen($this->currentShippingMethod) > 0) {
            return $this->currentShippingMethod;
        }

        $shippingAddress = $this->getContext()->getShippingAddressState()->getAddress();
        $currentShippingMethod = (string)$shippingAddress->getShippingMethod();
        $sanitizedShippingMethod = $this->sanitizeShippingMethod($currentShippingMethod);

        if ($sanitizedShippingMethod !== $currentShippingMethod) {
            $this->saveValue($sanitizedShippingMethod);
        }

        return $sanitizedShippingMethod;
    }

    public function saveValue(mixed $value): void
    {
        $shippingMethodCode = (string)$value;
        $shippingMethodCode = $this->sanitizeShippingMethod($shippingMethodCode);

        $quote = $this->getContext()->getCheckoutState()->getQuote();
        $this->updateShippingMethod->execute($shippingMethodCode);
        $this->currentShippingMethod = $quote->getShippingAddress()->getShippingMethod();

        $this->eventManager->dispatch('loki_checkout_shipping_method_update', [
            'method' => $this->currentShippingMethod
        ]);
    }

    protected function sanitizeShippingMethod(string $shippingMethodCode): string
    {
        // @todo: Move this in a separate utility class
        // @todo: Move this to ShipperHQ only?
        if ($shippingMethodCode === 'multicarrier_multicarrier') {
            return $shippingMethodCode;
        }

        if (strlen($shippingMethodCode) === 0) {
            return $this->getDefaultShippingMethod();
        }

        $shippingMethods = $this->getShippingMethods();
        if ($shippingMethods === []) {
            $this->component->getLocalMessageRegistry()->addError('No shipping methods available');

            return '';
        }

        if (false === array_key_exists($shippingMethodCode, $this->getAvailableShippingMethods())) {
            $this->component->getLocalMessageRegistry()->addError('Chosen shipping method is not available');

            return $this->getDefaultShippingMethod();
        }

        return $shippingMethodCode;
    }

    /**
     * Rates with an error (like carriers with "Show Method if Not Applicable") are listed, but not selectable
     *
     * @return ShippingMethodInterface[]
     */
    private function getAvailableShippingMethods(): array
    {
        return array_filter(
            $this->getShippingMethods(),
            fn (ShippingMethodInterface $shippingMethod) => false !== $shippingMethod->getAvailable()
        );
    }

    private function getDefaultShippingMethod(): string
    {
        if (false === $this->getContext()->getModuleConfig()->selectDefaultShippingMethod()) {
            return '';
        }

        $shippingMethods = $this->getAvailableShippingMethods();
        if ($shippingMethods === []) {
            return '';
        }

        return (string)array_key_first($shippingMethods);
    }
}
