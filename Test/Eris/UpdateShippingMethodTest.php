<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use LokiCheckout\Core\Util\Checkout\UpdateShippingMethod;
use LokiCheckout\Core\ViewModel\CheckoutState;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Model\Quote\Address\Rate;
use PHPUnit\Framework\TestCase;

final class UpdateShippingMethodTest extends TestCase
{
    use TestTrait;

    public function testClearingShippingIsIdempotentForAnyNumberOfRates(): void
    {
        $this->forAll(Generators::choose(0, 10))->then(function (int $count): void {
            $rates = [];
            for ($i = 0; $i < $count; $i++) {
                $rates[] = $this->getMockBuilder(Rate::class)->disableOriginalConstructor()->onlyMethods([])->getMock();
            }

            $address = $this->getMockBuilder(Address::class)
                ->disableOriginalConstructor()
                ->onlyMethods(['getShippingRatesCollection'])
                ->getMock();
            $address->method('getShippingRatesCollection')->willReturn($rates);
            $address->setShippingMethod('flatrate_flatrate');
            $quote = $this->createStub(Quote::class);
            $quote->method('getShippingAddress')->willReturn($address);
            $state = $this->createStub(CheckoutState::class);
            $state->method('getQuote')->willReturn($quote);
            $subject = new UpdateShippingMethod($state);

            $this->assertCount($count, $address->getAllShippingRates());
            for ($attempt = 0; $attempt < 2; $attempt++) {
                $subject->execute('');
                $this->assertSame('', $address->getShippingMethod());
                $this->assertSame([], $address->getAllShippingRates());
            }
        });
    }
}
