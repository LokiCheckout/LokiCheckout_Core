<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Component\Checkout\Other\Agreements;

use Loki\Components\Component\AbstractComponentContext;
use Loki\Components\Component\ComponentInterface;
use LokiCheckout\Core\Component\Checkout\Other\Agreements\AgreementsRepository;
use LokiCheckout\Core\Test\Unit\Stub\CheckoutSessionAgreementsStub;
use LokiCheckout\Core\ViewModel\CheckoutState;
use Magento\CheckoutAgreements\Api\CheckoutAgreementsListInterface;
use Magento\CheckoutAgreements\Model\Agreement;
use Magento\CheckoutAgreements\Model\Api\SearchCriteria\ActiveStoreAgreementsFilter;
use Magento\Framework\Api\SearchCriteriaInterface;
use PHPUnit\Framework\TestCase;

final class AgreementsRepositoryTest extends TestCase
{
    public function testGetCheckoutAgreementsQueriesOnlyOnce(): void
    {
        $agreements = [$this->createAgreement(1), $this->createAgreement(2)];
        $repository = $this->createRepository($agreements, 1);

        $this->assertSame($agreements, $repository->getCheckoutAgreements());
        $this->assertSame($agreements, $repository->getCheckoutAgreements());
    }

    public function testGetCheckoutAgreementsMemoizesEmptyResult(): void
    {
        $repository = $this->createRepository([], 1);

        $this->assertSame([], $repository->getCheckoutAgreements());
        $this->assertSame([], $repository->getCheckoutAgreements());
    }

    public function testGetValueReusesMemoizedAgreements(): void
    {
        $repository = $this->createRepository([$this->createAgreement(1), $this->createAgreement(2)], 1);

        $expected = [
            'LokiCheckoutAgreementComponent1' => false,
            'LokiCheckoutAgreementComponent2' => false,
        ];

        $this->assertCount(2, $repository->getCheckoutAgreements());
        $this->assertSame($expected, $repository->getValue());
        $this->assertSame($expected, $repository->getValue());
    }

    private function createAgreement(int $id): Agreement
    {
        $agreement = $this->createMock(Agreement::class);
        $agreement->method('getAgreementId')->willReturn($id);

        return $agreement;
    }

    private function createRepository(array $agreements, int $expectedQueries): AgreementsRepository
    {
        $searchCriteria = $this->createMock(SearchCriteriaInterface::class);

        $filter = $this->createMock(ActiveStoreAgreementsFilter::class);
        $filter->expects($this->exactly($expectedQueries))->method('buildSearchCriteria')->willReturn($searchCriteria);

        $list = $this->createMock(CheckoutAgreementsListInterface::class);
        $list->expects($this->exactly($expectedQueries))
            ->method('getList')
            ->with($searchCriteria)
            ->willReturn($agreements);

        $checkoutState = $this->createMock(CheckoutState::class);
        $checkoutState->method('getCheckoutSession')->willReturn(CheckoutSessionAgreementsStub::create());

        $context = new AbstractComponentContext([], [
            'activeStoreAgreementsFilter' => $filter,
            'checkoutAgreementsList' => $list,
            'checkoutState' => $checkoutState,
        ]);

        $component = $this->createMock(ComponentInterface::class);
        $component->method('getContext')->willReturn($context);

        $repository = new AgreementsRepository();
        $repository->setComponent($component);

        return $repository;
    }
}
