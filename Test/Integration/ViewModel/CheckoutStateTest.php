<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\ViewModel;

use Loki\Components\Exception\RedirectException;
use Loki\Components\Util\Ajax;
use LokiCheckout\Core\ViewModel\CheckoutState;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Checkout\Api\TotalsInformationManagementInterface;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\UrlInterface;
use Magento\Quote\Api\Data\TotalsInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Item;
use Magento\Quote\Model\QuoteFactory;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use PHPUnit\Framework\TestCase;

#[AppArea('frontend')]
#[DataFixture(ProductFixture::class, as: 'product')]
class CheckoutStateTest extends TestCase
{
    public function testInactiveSessionQuoteRedirectsOnAjaxRequest(): void
    {
        $quote = $this->createQuote(1006);
        $quote->setIsActive(false);
        $session = $this->createMock(CheckoutSession::class);
        $session->method('getQuote')->willReturn($quote);
        $ajax = $this->createMock(Ajax::class);
        $ajax->method('isAjax')->willReturn(true);
        $state = ObjectManager::getInstance()->create(CheckoutState::class, [
            'checkoutSession' => $session,
            'ajax' => $ajax,
        ]);
        $state->setQuoteId((int)$quote->getId());

        $this->expectException(RedirectException::class);
        $this->expectExceptionMessage((string)__('Your cart is no longer available.'));
        $state->getQuote();
    }

    public function testRemovingLastItemRedirectsInsteadOfCalculatingTotals(): void
    {
        $quote = $this->createQuote(1004);
        $state = $this->createCheckoutState($quote, []);
        $quote->removeItem(1);
        $this->assertEmptyCartRedirect($state);
    }

    public function testRemovingLastItemRedirectsInsteadOfReturningCachedTotals(): void
    {
        $quote = $this->createQuote(1005);
        $totals = $this->createMock(TotalsInterface::class);
        $state = $this->createCheckoutState($quote, [$totals]);
        $this->assertSame($totals, $state->calculateTotals());
        $quote->removeItem(1);
        $this->assertEmptyCartRedirect($state);
    }

    private function assertEmptyCartRedirect(CheckoutState $state): void
    {
        try {
            $state->calculateTotals();
            $this->fail('Expected empty cart to redirect instead of returning totals');
        } catch (RedirectException $exception) {
            $this->assertSame((string)__('No items in cart'), $exception->getMessage());
            $this->assertSame(
                ObjectManager::getInstance()->get(UrlInterface::class)->getUrl('checkout/cart'),
                $exception->getUrl()
            );
        }
    }

    public function testCalculateTotalsIsNotSharedBetweenInstances(): void
    {
        $totals1 = $this->createMock(TotalsInterface::class);
        $totals2 = $this->createMock(TotalsInterface::class);

        $checkoutState1 = $this->createCheckoutState($this->createQuote(1001), [$totals1]);
        $checkoutState2 = $this->createCheckoutState($this->createQuote(1002), [$totals2]);

        $this->assertSame($totals1, $checkoutState1->calculateTotals());
        $this->assertSame($totals2, $checkoutState2->calculateTotals());
    }

    public function testCalculateTotalsIsRecalculatedAfterReset(): void
    {
        $totals1 = $this->createMock(TotalsInterface::class);
        $totals2 = $this->createMock(TotalsInterface::class);

        $quote = $this->createQuote(1003);
        $checkoutState = $this->createCheckoutState($quote, [$totals1, $totals2]);

        $this->assertSame($totals1, $checkoutState->calculateTotals());
        $this->assertSame($totals1, $checkoutState->calculateTotals());

        $checkoutState->reset();
        $checkoutState->setQuote($quote);
        $this->assertSame($totals2, $checkoutState->calculateTotals());
    }

    /**
     * @param TotalsInterface[] $totals
     */
    private function createCheckoutState(Quote $quote, array $totals): CheckoutState
    {
        $totalsInformationManagement = $this->createMock(TotalsInformationManagementInterface::class);
        $calculate = $totalsInformationManagement->expects($this->exactly(count($totals)))->method('calculate');
        if ($totals) {
            $calculate->willReturnOnConsecutiveCalls(...$totals);
        }
        $ajax = $this->createMock(Ajax::class);
        $ajax->method('isAjax')->willReturn(true);

        /** @var CheckoutState $checkoutState */
        $checkoutState = ObjectManager::getInstance()->create(CheckoutState::class, [
            'totalsInformationManagement' => $totalsInformationManagement,
            'ajax' => $ajax,
        ]);

        $checkoutState->setQuoteId((int)$quote->getId());
        $checkoutState->setQuote($quote);

        return $checkoutState;
    }

    private function createQuote(int $quoteId): Quote
    {
        $quote = ObjectManager::getInstance()->get(QuoteFactory::class)->create();
        $quote->setId($quoteId);
        $product = DataFixtureStorageManager::getStorage()->get('product');
        $item = ObjectManager::getInstance()->create(Item::class);
        $item->setQuote($quote)->setProduct($product)->setQty(1)->setId(1);
        $quote->getItemsCollection()->load()->addItem($item);
        $quote->setItemsQty(1);
        $this->assertTrue($quote->hasItems());
        $quote->getShippingAddress()->setCountryId('NL');
        $quote->getBillingAddress()->setCountryId('NL');

        return $quote;
    }
}
