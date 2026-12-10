<?php declare(strict_types=1);

namespace LokiCheckout\Core\Component\Checkout\Customer\Gender;

use LokiCheckout\Core\Component\Base\QuoteField\QuoteFieldViewModel;
use Magento\Store\Model\ScopeInterface;

class GenderViewModel extends QuoteFieldViewModel
{
    public function getFieldLabel(): string
    {
        return (string)__('Gender');
    }

    public function isRequired(): bool
    {
        $showGender = (string)$this->getContext()->getScopeConfig()->getValue(
            'customer/address/gender_show',
            ScopeInterface::SCOPE_STORE
        );

        if ($showGender === 'req') {
            return true;
        }

        return parent::isRequired();
    }
}
