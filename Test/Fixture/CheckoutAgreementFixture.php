<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Fixture;

use Magento\CheckoutAgreements\Model\Agreement;
use Magento\CheckoutAgreements\Model\AgreementFactory;
use Magento\CheckoutAgreements\Model\AgreementModeOptions;
use Magento\CheckoutAgreements\Model\ResourceModel\Agreement as AgreementResource;
use Magento\Framework\DataObject;
use Magento\TestFramework\Fixture\RevertibleDataFixtureInterface;

class CheckoutAgreementFixture implements RevertibleDataFixtureInterface
{
    private const DEFAULT_DATA = [
        'name' => 'Test Agreement',
        'content' => 'Test agreement content',
        'checkbox_text' => 'I accept the test agreement',
        'is_active' => 1,
        'is_html' => 0,
        'mode' => AgreementModeOptions::MODE_MANUAL,
        'stores' => [0],
    ];

    public function __construct(
        private readonly AgreementFactory $agreementFactory,
        private readonly AgreementResource $agreementResource,
    ) {
    }

    public function apply(array $data = []): ?DataObject
    {
        $agreement = $this->agreementFactory->create();
        $agreement->setData(array_merge(self::DEFAULT_DATA, $data));
        $this->agreementResource->save($agreement);

        return $agreement;
    }

    public function revert(DataObject $data): void
    {
        $agreement = $this->agreementFactory->create();
        $this->agreementResource->load($agreement, $data->getId());
        if ($agreement instanceof Agreement && $agreement->getId()) {
            $this->agreementResource->delete($agreement);
        }
    }
}
