<?php declare(strict_types=1);

namespace LokiCheckout\Core\Util\Checkout;

use LokiCheckout\Core\ViewModel\CheckoutState;
use Magento\Framework\DataObject;
use Magento\Quote\Api\Data\AddressInterface;

class UpdatePickupAddress
{
    public function __construct(
        private readonly CheckoutState $checkoutState,
    ) {
    }

    public function update(AddressInterface $address): void
    {
        $fields = $this->getFields();
        $shippingAddress = $this->checkoutState->getQuote()->getShippingAddress();

        foreach ($fields as $field) {
            $shippingAddress->setData($field, $this->getFieldValue($address, $field));
        }

        $shippingAddress->setSameAsBilling(0);
        $shippingAddress->setSaveInAddressBook(0);
    }

    /**
     * @return string[]
     */
    public function getFields(): array
    {
        return [
            'company',
            'street',
            'city',
            'region',
            'region_id',
            'country_id',
            'postcode',
            'telephone',
            'fax',
            'vat_id',
            'prefix',
            'suffix',
        ];
    }

    /**
     * @return string[]|string|null
     */
    private function getFieldValue(AddressInterface $address, string $field): array|string|null
    {
        $value = $this->getRawFieldValue($address, $field);
        if (is_array($value)) {
            return array_map(static fn (mixed $line): string => is_scalar($line) ? (string)$line : '', $value);
        }

        return is_scalar($value) ? (string)$value : null;
    }

    private function getRawFieldValue(AddressInterface $address, string $field): mixed
    {
        if ($address instanceof DataObject) {
            return $address->getData($field);
        }

        $getter = 'get' . str_replace('_', '', ucwords($field, '_'));
        $callable = [$address, $getter];
        if (false === is_callable($callable)) {
            return null;
        }

        return $callable();
    }
}
