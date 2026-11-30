<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Plugin;

use LokiCheckout\Core\Plugin\SkipCustomerCopyingPlugin;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Quote\Model\Quote;
use PHPUnit\Framework\TestCase;

final class SkipCustomerCopyingPluginTest extends TestCase
{
    public function testReusesTheQuoteForTheSameCustomerAndGroup(): void
    {
        $quote = $this->createQuote('42', '3');
        $customer = $this->createCustomer(42, 3);

        self::assertSame(
            $quote,
            (new SkipCustomerCopyingPlugin())->aroundSetCustomer(
                $quote,
                static fn (): never => self::fail('Customer data must not be copied again'),
                $customer
            )
        );
    }

    public function testDelegatesWhenTheCustomerIsMissing(): void
    {
        $this->assertDelegates($this->createMock(Quote::class), null);
    }

    public function testDelegatesForAnUnassignedQuote(): void
    {
        $this->assertDelegates($this->createQuote(null, '3'), $this->createCustomer(42, 3));
    }

    public function testDelegatesWhenTheCustomerIdChanges(): void
    {
        $this->assertDelegates($this->createQuote('41', '3'), $this->createCustomer(42, 3));
    }

    public function testDelegatesWhenOnlyTheCustomerGroupChanges(): void
    {
        $this->assertDelegates($this->createQuote('42', '2'), $this->createCustomer(42, 3));
    }

    private function assertDelegates(Quote $quote, ?CustomerInterface $customer): void
    {
        $updated = $this->createMock(Quote::class);
        $result = (new SkipCustomerCopyingPlugin())->aroundSetCustomer(
            $quote,
            static function (?CustomerInterface $received) use ($customer, $updated): Quote {
                self::assertSame($customer, $received);
                return $updated;
            },
            $customer
        );

        self::assertSame($updated, $result);
    }

    private function createQuote(?string $id, string $groupId): Quote
    {
        $quote = $this->getMockBuilder(Quote::class)->disableOriginalConstructor()->onlyMethods([])->getMock();
        $quote->setData('customer_id', $id);
        $quote->setData('customer_group_id', $groupId);

        return $quote;
    }

    private function createCustomer(int $id, int $groupId): CustomerInterface
    {
        $customer = $this->createMock(CustomerInterface::class);
        $customer->method('getId')->willReturn($id);
        $customer->method('getGroupId')->willReturn($groupId);

        return $customer;
    }
}
