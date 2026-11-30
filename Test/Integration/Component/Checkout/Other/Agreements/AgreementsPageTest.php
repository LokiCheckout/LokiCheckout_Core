<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Component\Checkout\Other\Agreements;

use LokiCheckout\Core\Test\Fixture\CheckoutAgreementFixture;
use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\CheckoutAgreements\Api\CheckoutAgreementsListInterface;
use Magento\CheckoutAgreements\Model\Agreement;
use Magento\CheckoutAgreements\Model\CheckoutAgreementsList;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\App\Response\Http;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\ObjectManager;

#[
    DataFixture(ProductFixture::class, as: 'product'),
    DataFixture(GuestCartFixture::class, as: 'cart'),
    DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
    DataFixture(CheckoutAgreementFixture::class, ['is_active' => 1, 'mode' => 1], as: 'agreement'),
    AppArea('frontend'),
]
final class AgreementsPageTest extends LokiCheckoutTestCase
{
    #[ConfigFixture('checkout/options/enable_agreements', 1, 'store', 'default')]
    public function testActiveAgreementIsNotCheckedByDefault(): void
    {
        $agreement = $this->fixtures->get('agreement');
        $this->assertInstanceOf(Agreement::class, $agreement);

        $body = $this->dispatchWithTypedAgreements();

        $pattern = '/<input[^>]*data-id="' . (int)$agreement->getId() . '"[^>]*>/s';
        $this->assertSame(1, preg_match($pattern, $body, $matches), 'Agreement checkbox not found on page');
        $this->assertDoesNotMatchRegularExpression('/\schecked(\s|>|\/)/', $matches[0]);
    }

    private function dispatchWithTypedAgreements(): string
    {
        /** @var ObjectManager $objectManager */
        $objectManager = ObjectManager::getInstance();
        $originalList = $objectManager->get(CheckoutAgreementsList::class);
        $typedList = new class($originalList) implements CheckoutAgreementsListInterface {
            public function __construct(
                private readonly CheckoutAgreementsListInterface $originalList,
            ) {
            }

            public function getList(SearchCriteriaInterface $searchCriteria): array
            {
                $agreements = $this->originalList->getList($searchCriteria);
                foreach ($agreements as $agreement) {
                    $agreement->setIsActive((bool)$agreement->getIsActive());
                }

                return $agreements;
            }
        };

        $objectManager->addSharedInstance($typedList, CheckoutAgreementsListInterface::class);
        $objectManager->addSharedInstance($typedList, CheckoutAgreementsList::class);

        try {
            $this->dispatchToCheckout();
        } finally {
            $objectManager->removeSharedInstance(CheckoutAgreementsListInterface::class);
            $objectManager->removeSharedInstance(CheckoutAgreementsList::class);
        }

        /** @var Http $response */
        $response = $this->getResponse();

        return (string)$response->getBody();
    }
}
