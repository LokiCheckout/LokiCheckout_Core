<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Component\Checkout\Address\Region;

use LokiCheckout\Core\Component\Checkout\Address\Region\RegionRepository;
use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use LokiCheckout\Core\Util\RegionProvider;
use Magento\Quote\Test\Fixture\GuestCart;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;

#[AppArea('frontend')]
#[DataFixture(GuestCart::class, as: 'cart')]
final class RegionRepositoryTest extends LokiCheckoutTestCase
{
    public function testShippingReturnsDirectoryIdAndBillingReturnsFreeformRegion(): void
    {
        $quote = $this->getCart();
        $shipping = $quote->getShippingAddress();
        $billing = $quote->getBillingAddress();
        $shipping->setCountryId('US')->setSameAsBilling(0);
        $billing->setCountryId('NL')->setRegionId(0);
        $regionProvider = $this->getObjectManager()->get(RegionProvider::class);
        self::assertInstanceOf(RegionProvider::class, $regionProvider);
        $regionId = $regionProvider->getRegionId('US', 'California');
        self::assertGreaterThan(0, $regionId);
        $shippingRepository = $this->getCheckoutComponent('loki-checkout.shipping.address.region')->getRepository();
        $billingRepository = $this->getCheckoutComponent('loki-checkout.billing.address.region')->getRepository();
        self::assertInstanceOf(RegionRepository::class, $shippingRepository);
        self::assertInstanceOf(RegionRepository::class, $billingRepository);

        $shippingRepository->saveValue($regionId);
        $shipping->setRegion('California');
        $billingRepository->saveValue('Noord-Holland');

        self::assertSame((string)$regionId, $shippingRepository->getValue());
        self::assertSame($regionId, (int)$shipping->getRegionId());
        self::assertSame('Noord-Holland', $billingRepository->getValue());
        self::assertSame('Noord-Holland', $billing->getRegion());
        self::assertSame(0, (int)$billing->getRegionId());
    }

    public function testSavingFreeformRegionResetsPreviousRegionId(): void
    {
        $quote = $this->getCart();
        $billing = $quote->getBillingAddress();
        $billing->setCountryId('US');
        $regionProvider = $this->getObjectManager()->get(RegionProvider::class);
        self::assertInstanceOf(RegionProvider::class, $regionProvider);
        $regionId = $regionProvider->getRegionId('US', 'California');
        self::assertGreaterThan(0, $regionId);
        $repository = $this->getCheckoutComponent('loki-checkout.billing.address.region')->getRepository();
        self::assertInstanceOf(RegionRepository::class, $repository);

        $repository->saveValue($regionId);
        self::assertSame((string)$regionId, $repository->getValue());

        $billing->setCountryId('NL');
        $repository->saveValue('Noord-Holland');

        self::assertSame('Noord-Holland', $repository->getValue());
        self::assertSame('Noord-Holland', $billing->getRegion());
        self::assertSame(0, (int)$billing->getRegionId());
    }
}
