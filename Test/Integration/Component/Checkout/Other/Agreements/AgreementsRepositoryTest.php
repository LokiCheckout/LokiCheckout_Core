<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Component\Checkout\Other\Agreements;

use LokiCheckout\Core\Component\Checkout\Other\Agreements\AgreementsRepository;
use LokiCheckout\Core\Test\Fixture\CheckoutAgreementFixture;
use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\CheckoutAgreements\Model\Agreement;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use Magento\TestFramework\Fixture\DataFixture;

#[
    DataFixture(GuestCartFixture::class, as: 'cart'),
    DataFixture(CheckoutAgreementFixture::class, ['name' => 'First'], as: 'agreement1'),
    DataFixture(CheckoutAgreementFixture::class, ['name' => 'Second'], as: 'agreement2'),
    AppArea('frontend'),
]
final class AgreementsRepositoryTest extends LokiCheckoutTestCase
{
    private const BLOCK_NAME = 'loki-checkout.agreements';
    private const PREFIX = 'LokiCheckoutAgreementComponent';

    #[ConfigFixture('checkout/options/enable_agreements', 1, 'store', 'default')]
    public function testGetValueWithoutSavedAgreements(): void
    {
        $repository = $this->getRepository();

        $this->assertSame([
            self::PREFIX . $this->getAgreementId('agreement1') => false,
            self::PREFIX . $this->getAgreementId('agreement2') => false,
        ], $repository->getValue());
    }

    #[ConfigFixture('checkout/options/enable_agreements', 1, 'store', 'default')]
    public function testSaveValueAndGetValueRoundTrip(): void
    {
        $repository = $this->getRepository();
        $firstKey = self::PREFIX . $this->getAgreementId('agreement1');
        $secondKey = self::PREFIX . $this->getAgreementId('agreement2');

        $repository->saveValue([$firstKey => true, $secondKey => false]);
        $this->assertSame([$firstKey => true, $secondKey => false], $repository->getValue());

        $repository->saveValue([$firstKey => true, $secondKey => true]);
        $this->assertSame([$firstKey => true, $secondKey => true], $repository->getValue());
    }

    #[ConfigFixture('checkout/options/enable_agreements', 1, 'store', 'default')]
    public function testSaveValueIgnoresUnknownAgreements(): void
    {
        $repository = $this->getRepository();

        $repository->saveValue([self::PREFIX . '999999' => true]);

        $this->assertSame([
            self::PREFIX . $this->getAgreementId('agreement1') => false,
            self::PREFIX . $this->getAgreementId('agreement2') => false,
        ], $repository->getValue());
    }

    #[ConfigFixture('checkout/options/enable_agreements', 1, 'store', 'default')]
    public function testSaveValueIgnoresInvalidValues(): void
    {
        $repository = $this->getRepository();
        $firstKey = self::PREFIX . $this->getAgreementId('agreement1');
        $repository->saveValue([$firstKey => true]);

        $repository->saveValue('invalid');
        $repository->saveValue([]);

        $this->assertSame([
            $firstKey => true,
            self::PREFIX . $this->getAgreementId('agreement2') => false,
        ], $repository->getValue());
    }

    private function getRepository(): AgreementsRepository
    {
        $this->getCart();
        $this->getObjectManager()->get(CheckoutSession::class)->unsAgreementIds();

        $repository = $this->getCheckoutComponent(self::BLOCK_NAME)->getRepository();
        $this->assertInstanceOf(AgreementsRepository::class, $repository);

        return $repository;
    }

    private function getAgreementId(string $fixtureName): int
    {
        $agreement = $this->fixtures->get($fixtureName);
        $this->assertInstanceOf(Agreement::class, $agreement);

        return (int)$agreement->getId();
    }
}
