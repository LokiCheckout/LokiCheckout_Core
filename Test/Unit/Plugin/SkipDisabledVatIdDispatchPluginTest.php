<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Plugin;

use Loki\Components\Component\ComponentInterface;
use Loki\Components\Component\ComponentRepositoryInterface;
use Loki\Components\Util\Controller\RepositoryDispatcher;
use LokiCheckout\Core\Component\Checkout\Address\VatId\VatIdRepository;
use LokiCheckout\Core\Config\Config;
use LokiCheckout\Core\Plugin\SkipDisabledVatIdDispatchPlugin;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SkipDisabledVatIdDispatchPluginTest extends TestCase
{
    #[DataProvider('getCases')]
    public function testDispatchIsOnlySkippedForADisabledVatId(
        string $repositoryClass,
        bool $enabled,
        int $expectedCalls
    ): void {
        $config = $this->createStub(Config::class);
        $config->method('isVatIdEnabled')->willReturn($enabled);
        $component = $this->createStub(ComponentInterface::class);
        $component->method('getRepository')->willReturn($this->createStub($repositoryClass));
        $calls = 0;

        (new SkipDisabledVatIdDispatchPlugin($config))->aroundDispatch(
            $this->createStub(RepositoryDispatcher::class),
            static function () use (&$calls): void {
                $calls++;
            },
            $component,
            'NL000000000B00'
        );

        $this->assertSame($expectedCalls, $calls);
    }

    public static function getCases(): array
    {
        return [
            'disabled VAT ID' => [VatIdRepository::class, false, 0],
            'enabled VAT ID' => [VatIdRepository::class, true, 1],
            'other component' => [ComponentRepositoryInterface::class, false, 1],
        ];
    }
}
