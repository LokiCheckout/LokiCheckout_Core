<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\ViewModel;

use Loki\Components\Util\Ajax;
use LokiCheckout\Core\Util\Checkout\SaveCart;
use LokiCheckout\Core\ViewModel\CheckoutState;
use Magento\Checkout\Api\Data\TotalsInformationInterfaceFactory;
use Magento\Checkout\Api\TotalsInformationManagementInterface;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ResponseFactory;
use Magento\Framework\UrlFactory;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Model\QuoteIdToMaskedQuoteIdInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class CheckoutStateTest extends TestCase
{
    private const QUOTE_ID = 42;

    private CheckoutSession&MockObject $checkoutSession;
    private CartRepositoryInterface&MockObject $cartRepository;
    private ScopeConfigInterface&MockObject $scopeConfig;
    private CheckoutState $checkoutState;

    protected function setUp(): void
    {
        require_once __DIR__ . '/../Stub/TotalsInformationInterfaceFactory.php';

        $this->checkoutSession = $this->createMock(CheckoutSession::class);
        $this->cartRepository = $this->createMock(CartRepositoryInterface::class);
        $this->scopeConfig = $this->createMock(ScopeConfigInterface::class);

        $this->checkoutState = new CheckoutState(
            $this->checkoutSession,
            $this->createMock(CustomerSession::class),
            $this->cartRepository,
            $this->createMock(QuoteIdToMaskedQuoteIdInterface::class),
            $this->createMock(UrlFactory::class),
            $this->createMock(ResponseFactory::class),
            $this->createMock(Ajax::class),
            $this->createMock(SaveCart::class),
            $this->createMock(TotalsInformationManagementInterface::class),
            $this->createMock(TotalsInformationInterfaceFactory::class),
            $this->scopeConfig
        );
        $this->checkoutState->setQuoteId(self::QUOTE_ID);
    }

    public function testEmptyCountriesGetTheDefaultCountry(): void
    {
        $this->scopeConfig->method('getValue')->willReturn('NL');
        $quote = $this->createQuote('', '');
        $this->checkoutSession->method('getQuote')->willReturn($quote);

        $result = $this->checkoutState->getQuote();

        self::assertSame($quote, $result);
        self::assertSame('NL', $quote->getShippingAddress()->getCountryId());
        self::assertSame('NL', $quote->getBillingAddress()->getCountryId());
    }

    public function testExistingCountriesAreKeptWithoutReadingTheConfig(): void
    {
        $this->scopeConfig->expects(self::never())->method('getValue');
        $quote = $this->createQuote('DE', 'BE');
        $this->checkoutSession->method('getQuote')->willReturn($quote);

        $this->checkoutState->getQuote();
        $this->checkoutState->getQuote();

        self::assertSame('DE', $quote->getShippingAddress()->getCountryId());
        self::assertSame('BE', $quote->getBillingAddress()->getCountryId());
    }

    public function testDefaultCountryIsReadFromTheConfigOnlyOnce(): void
    {
        $this->scopeConfig->expects(self::once())
            ->method('getValue')
            ->with('general/country/default')
            ->willReturn('NL');
        $quote = $this->createQuote('', '');
        $this->checkoutSession->method('getQuote')->willReturn($quote);

        $this->checkoutState->getQuote();
        $this->checkoutState->getQuote();
        $this->checkoutState->getQuote();

        self::assertSame('NL', $quote->getShippingAddress()->getCountryId());
        self::assertSame('NL', $quote->getBillingAddress()->getCountryId());
    }

    public function testCountryClearedAfterTheFirstCallGetsTheDefaultAgain(): void
    {
        $this->scopeConfig->expects(self::once())->method('getValue')->willReturn('NL');
        $quote = $this->createQuote('DE', 'DE');
        $this->checkoutSession->method('getQuote')->willReturn($quote);

        $this->checkoutState->getQuote();
        $quote->getShippingAddress()->setCountryId('');
        $quote->getBillingAddress()->setCountryId(null);

        $this->checkoutState->getQuote();

        self::assertSame('NL', $quote->getShippingAddress()->getCountryId());
        self::assertSame('NL', $quote->getBillingAddress()->getCountryId());
    }

    public function testPersistedQuoteGetsTheDefaultCountry(): void
    {
        $this->scopeConfig->method('getValue')->willReturn('NL');
        $quote = $this->createQuote('', '');
        $this->cartRepository->expects(self::once())->method('get')->with(self::QUOTE_ID)->willReturn($quote);

        $result = $this->checkoutState->getPersistedQuote();

        self::assertSame($quote, $result);
        self::assertSame('NL', $quote->getShippingAddress()->getCountryId());
        self::assertSame('NL', $quote->getBillingAddress()->getCountryId());
    }

    public function testQuoteSetExplicitlyGetsTheDefaultCountry(): void
    {
        $this->scopeConfig->method('getValue')->willReturn('NL');
        $quote = $this->createQuote('', 'BE', self::QUOTE_ID);
        $this->checkoutState->setQuote($quote);

        $result = $this->checkoutState->getQuote();

        self::assertSame($quote, $result);
        self::assertSame('NL', $quote->getShippingAddress()->getCountryId());
        self::assertSame('BE', $quote->getBillingAddress()->getCountryId());
    }

    public function testQuoteLoadedAfterResetGetsTheDefaultCountry(): void
    {
        $this->scopeConfig->expects(self::once())->method('getValue')->willReturn('NL');
        $firstQuote = $this->createQuote('DE', 'DE');
        $secondQuote = $this->createQuote('', '');
        $this->checkoutSession->method('getQuote')->willReturnOnConsecutiveCalls($firstQuote, $secondQuote);

        $this->checkoutState->getQuote();
        $this->checkoutState->reset();
        $result = $this->checkoutState->getQuote();

        self::assertSame($secondQuote, $result);
        self::assertSame('NL', $secondQuote->getShippingAddress()->getCountryId());
        self::assertSame('NL', $secondQuote->getBillingAddress()->getCountryId());
    }

    public function testDefaultCountryIsReadAgainAfterTheStateIsReset(): void
    {
        $this->scopeConfig->expects(self::exactly(2))->method('getValue')->willReturnOnConsecutiveCalls('NL', 'BE');
        $firstQuote = $this->createQuote('', '');
        $secondQuote = $this->createQuote('', '', 43);

        $this->checkoutState->setQuote($firstQuote);
        $this->checkoutState->getQuote();
        $this->checkoutState->_resetState();
        $this->checkoutState->reset();
        $this->checkoutState->setQuoteId(43);
        $this->checkoutState->setQuote($secondQuote);
        $this->checkoutState->getQuote();

        self::assertSame('NL', $firstQuote->getBillingAddress()->getCountryId());
        self::assertSame('BE', $secondQuote->getBillingAddress()->getCountryId());
    }

    private function createQuote(string $shippingCountryId, string $billingCountryId, int $id = self::QUOTE_ID): Quote
    {
        $quote = $this->createMock(Quote::class);
        $quote->method('getId')->willReturn($id);
        $quote->method('getShippingAddress')->willReturn($this->createAddress($shippingCountryId));
        $quote->method('getBillingAddress')->willReturn($this->createAddress($billingCountryId));

        return $quote;
    }

    private function createAddress(?string $countryId): Address
    {
        $address = $this->createMock(Address::class);
        $address->method('getCountryId')->willReturnCallback(function () use (&$countryId) {
            return $countryId;
        });
        $address->method('setCountryId')->willReturnCallback(function ($value) use (&$countryId, $address) {
            $countryId = $value;
            return $address;
        });

        return $address;
    }
}
