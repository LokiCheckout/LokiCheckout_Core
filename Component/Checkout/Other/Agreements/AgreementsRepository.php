<?php declare(strict_types=1);

namespace LokiCheckout\Core\Component\Checkout\Other\Agreements;

use Magento\CheckoutAgreements\Api\Data\AgreementInterface;
use Loki\Components\Component\ComponentRepository;

/**
 * @method AgreementsContext getContext()
 */
class AgreementsRepository extends ComponentRepository
{
    private ?array $checkoutAgreements = null;

    /**
     * @return AgreementInterface[]
     */
    public function getCheckoutAgreements(): array
    {
        if ($this->checkoutAgreements === null) {
            $searchCriteria = $this->getContext()->getActiveStoreAgreementsFilter()->buildSearchCriteria();
            $this->checkoutAgreements = $this->getContext()->getCheckoutAgreementsList()->getList($searchCriteria);
        }

        return $this->checkoutAgreements;
    }

    public function getValue(): mixed
    {
        $savedAgreements = (array)$this->getContext()->getCheckoutState()->getCheckoutSession()->getAgreementIds();

        $value = [];
        foreach ($this->getCheckoutAgreements() as $agreement) {
            $agreementId = $agreement->getAgreementId();
            $value['LokiCheckoutAgreementComponent' . $agreementId] = in_array($agreementId, $savedAgreements);
        }

        return $value;
    }

    public function saveValue(mixed $value): void
    {
        if (empty($value) || false === is_array($value)) {
            return;
        }

        $savedAgreements = [];
        foreach ($value as $agreementId => $agreed) {
            if ($agreed !== true) {
                continue;
            }

            $savedAgreements[] = str_replace('LokiCheckoutAgreementComponent', '', $agreementId);
        }

        $savedAgreements = array_unique($savedAgreements);

        $this->getContext()->getCheckoutState()->getCheckoutSession()->setAgreementIds($savedAgreements);
    }
}
