<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Util;

use Loki\Field\Util\OptionFactory;
use LokiCheckout\Core\Util\CustomerProvider;
use LokiCheckout\Core\Validator\CustomerAddressValidator;
use LokiCheckout\Core\ViewModel\CheckoutState;
use Magento\Customer\Api\AddressRepositoryInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\AddressSearchResultsInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\Model\Address\Config as AddressConfig;
use Magento\Customer\Model\Address\Mapper as AddressMapper;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Message\Manager as MessageManager;
use Magento\Framework\UrlFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class CustomerProviderTest extends TestCase
{
    private CustomerSession&MockObject $customerSession;
    private CustomerRepositoryInterface&MockObject $customerRepository;
    private AddressRepositoryInterface&MockObject $addressRepository;
    private SearchCriteriaBuilder&MockObject $searchCriteriaBuilder;
    private CustomerProvider $customerProvider;

    protected function setUp(): void
    {
        $this->customerSession = $this->createMock(CustomerSession::class);
        $this->customerSession->method('isLoggedIn')->willReturn(true);

        $checkoutState = $this->createMock(CheckoutState::class);
        $checkoutState->method('getCustomerSession')->willReturn($this->customerSession);

        $this->customerRepository = $this->createMock(CustomerRepositoryInterface::class);
        $this->addressRepository = $this->createMock(AddressRepositoryInterface::class);
        $this->searchCriteriaBuilder = $this->createMock(SearchCriteriaBuilder::class);

        $this->customerProvider = new CustomerProvider(
            $checkoutState,
            $this->customerRepository,
            $this->addressRepository,
            $this->searchCriteriaBuilder,
            $this->createMock(AddressConfig::class),
            $this->createMock(AddressMapper::class),
            $this->createMock(OptionFactory::class),
            $this->createMock(MessageManager::class),
            $this->createMock(CustomerAddressValidator::class),
            $this->createMock(UrlFactory::class)
        );
    }

    public function testCustomerIsLoadedOnceForRepeatedCalls(): void
    {
        $this->customerSession->method('getCustomerId')->willReturn('5');

        $customer = $this->createCustomer(5, '11', '12');
        $this->customerRepository->expects($this->once())->method('getById')->with(5)->willReturn($customer);

        $this->searchCriteriaBuilder->method('create')->willReturn($this->createMock(SearchCriteriaInterface::class));

        $searchResults = $this->createMock(AddressSearchResultsInterface::class);
        $searchResults->method('getItems')->willReturn([]);
        $this->addressRepository->method('getList')->willReturn($searchResults);

        $this->assertSame('11', $this->customerProvider->getDefaultShippingAddressId());
        $this->assertSame('12', $this->customerProvider->getDefaultBillingAddressId());
        $this->assertSame([], $this->customerProvider->getAddresses());
        $this->assertSame('11', $this->customerProvider->getDefaultShippingAddressId());
    }

    public function testCustomerIsReloadedWhenSessionCustomerIdChanges(): void
    {
        $this->customerSession->method('getCustomerId')->willReturnOnConsecutiveCalls('5', '5', '6', '6', '5');

        $customers = [5 => $this->createCustomer(5, '11', '12'), 6 => $this->createCustomer(6, '21', '22')];
        $this->customerRepository->expects($this->exactly(2))
            ->method('getById')
            ->willReturnCallback(fn(int $id) => $customers[$id]);

        $this->assertSame('11', $this->customerProvider->getDefaultShippingAddressId());
        $this->assertSame('12', $this->customerProvider->getDefaultBillingAddressId());
        $this->assertSame('21', $this->customerProvider->getDefaultShippingAddressId());
        $this->assertSame('22', $this->customerProvider->getDefaultBillingAddressId());
        $this->assertSame('11', $this->customerProvider->getDefaultShippingAddressId());
    }

    private function createCustomer(int $id, string $defaultShipping, string $defaultBilling): CustomerInterface
    {
        $customer = $this->createMock(CustomerInterface::class);
        $customer->method('getId')->willReturn($id);
        $customer->method('getDefaultShipping')->willReturn($defaultShipping);
        $customer->method('getDefaultBilling')->willReturn($defaultBilling);

        return $customer;
    }
}
