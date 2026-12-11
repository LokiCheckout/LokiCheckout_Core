<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Component\Base\Payment\ApplePay;

use LokiCheckout\Core\Component\Base\Payment\ApplePay\ApplePayRepository;
use LokiCheckout\Core\Util\StoreHostnames;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ApplePayRepositoryTest extends TestCase
{
    private const VALID_URL = 'https://apple-pay-gateway.apple.com/paymentservices/startSession';

    #[DataProvider('getValidationUrls')]
    public function testOnlyAppleValidationUrlsAreAccepted(string $validationUrl, bool $expected): void
    {
        $repository = $this->createRepository();
        $repository->saveValue([
            'task' => 'onValidateMerchant',
            'validationUrl' => $validationUrl,
            'originDomain' => 'example.com',
        ]);

        $this->assertSame($expected, $repository->validatedUrl === $validationUrl);
    }

    #[DataProvider('getOriginDomains')]
    public function testOnlyStoreOriginDomainsAreAccepted(string $originDomain, bool $expected): void
    {
        $repository = $this->createRepository();
        $repository->saveValue([
            'task' => 'onValidateMerchant',
            'validationUrl' => self::VALID_URL,
            'originDomain' => $originDomain,
        ]);

        $this->assertSame($expected, $repository->validatedOriginDomain === $originDomain);
    }

    public function testMissingValuesAreIgnored(): void
    {
        $repository = $this->createRepository();
        $repository->saveValue(['task' => 'onValidateMerchant']);

        $this->assertNull($repository->validatedUrl);
    }

    public static function getValidationUrls(): array
    {
        return [
            [self::VALID_URL, true],
            ['https://apple-pay-gateway-nc-pod5.apple.com/paymentservices/paymentSession', true],
            ['https://cn-apple-pay-gateway.apple.com/paymentservices/paymentSession', true],
            ['http://apple-pay-gateway.apple.com/paymentservices/startSession', false],
            ['https://apple-pay-gateway.apple.com.evil.example/', false],
            ['https://evil.example/?apple-pay-gateway.apple.com', false],
            ['https://user@apple-pay-gateway.apple.com/', false],
            ['https://apple-pay-gateway.apple.com:8080/', false],
            ['http://169.254.169.254/latest/meta-data/', false],
            ['file:///etc/passwd', false],
        ];
    }

    public static function getOriginDomains(): array
    {
        return [
            ['example.com', true],
            ['EXAMPLE.com', true],
            ['evil.example', false],
            ['example.com.evil.example', false],
            ['', false],
        ];
    }

    private function createRepository(): ApplePayRepository
    {
        $storeHostnames = $this->createStub(StoreHostnames::class);
        $storeHostnames->method('isStoreHostname')->willReturnCallback(
            static fn (string $hostname): bool => strtolower($hostname) === 'example.com'
        );

        return new class($storeHostnames) extends ApplePayRepository {
            public ?string $validatedUrl = null;
            public ?string $validatedOriginDomain = null;

            protected function onValidateMerchant(string $validationUrl, string $originDomain): void
            {
                $this->validatedUrl = $validationUrl;
                $this->validatedOriginDomain = $originDomain;
            }
        };
    }
}
