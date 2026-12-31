<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use LokiCheckout\Core\Config\Config;
use LokiCheckout\Core\Config\LayoutConfig;
use LokiCheckout\Core\Config\XmlConfig;
use LokiCheckout\Core\ViewModel\CheckoutState;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Module\Manager;
use PHPUnit\Framework\TestCase;

final class VatIdVisibilityTest extends TestCase
{
    use TestTrait;

    public function testVatIdIsEnabledWhenEitherSettingIsSet(): void
    {
        $this->forAll(
            Generators::elements('', '0', '1', 'opt', 'req'),
            Generators::elements('', '0', '1')
        )->then(function (string $taxvatShow, string $visibility): void {
            $scopeConfig = $this->createStub(ScopeConfigInterface::class);
            $scopeConfig->method('getValue')->willReturnCallback(
                static fn (string $path): string => $path === 'customer/address/taxvat_show' ? $taxvatShow : $visibility
            );
            $config = new Config(
                $this->createStub(CheckoutState::class),
                $scopeConfig,
                $this->createStub(Manager::class),
                $this->createStub(XmlConfig::class),
                new LayoutConfig(),
            );

            $this->assertSame((bool)$taxvatShow || (bool)$visibility, $config->isVatIdEnabled());
        });
    }
}
