<?php declare(strict_types=1);

namespace LokiCheckout\Core\Component\Checkout\Address\StreetLine;

use LokiCheckout\Core\Component\Base\AddressField\AddressFieldViewModel;
use Magento\Store\Model\ScopeInterface;

class StreetLineViewModel extends AddressFieldViewModel
{
    public function isAllowRendering(): bool
    {
        $streetLines = (int)$this->getContext()->getScopeConfig()->getValue(
            'customer/address/street_lines',
            ScopeInterface::SCOPE_STORE
        );

        if ($this->getIndex() >= $streetLines) {
            return false;
        }

        return parent::isAllowRendering();
    }

    public function isRequired(): bool
    {
        if ($this->getIndex() === 0) {
            return true;
        }

        return parent::isRequired();
    }

    public function showFieldLabel(): bool
    {
        if ($this->getIndex() > 0 && $this->getFieldLabelFromLayout() === '-') {
            return false;
        }

        return parent::showFieldLabel();
    }

    public function getFieldLabel(): string
    {
        $fieldLabel = $this->getFieldLabelFromLayout();
        if ($fieldLabel === '-') {
            return (string)__('Street Address Line %1', $this->getIndex() + 1);
        }

        if (strlen($fieldLabel) > 0) {
            return $fieldLabel;
        }

        return ucfirst($this->getFieldName());
    }

    private function getIndex(): int
    {
        $fieldName = $this->getFieldName();
        return (int)str_replace('street', '', $fieldName);
    }
}
