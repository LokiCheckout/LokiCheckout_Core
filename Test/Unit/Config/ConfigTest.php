<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Config;

use LokiCheckout\Core\Config\Config;
use LokiCheckout\Core\Config\LayoutConfig;
use LokiCheckout\Core\Config\XmlConfig;
use LokiCheckout\Core\Config\XmlConfig\Value\GridLayout;
use LokiCheckout\Core\Config\XmlConfig\Value\GridLayout\Grid;
use LokiCheckout\Core\ViewModel\CheckoutState;
use Magento\Checkout\Model\Session;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Module\Manager;
use Magento\Framework\View\Element\Template;
use Magento\Store\Model\ScopeInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class ConfigTest extends TestCase
{
    public function testGridSelectionIsReusedForEachLayoutAndResolvedCountry(): void
    {
        $germanGrid = new Grid('german', 'DE', '', 99, 6, 6);
        $dutchGrid = new Grid('dutch', 'NL', '', 99, 6, 6);
        $alternateGrid = new Grid('alternate', 'DE', '', 99, 6, 6);
        $updatedGrid = new Grid('updated', 'DE', '', 99, 6, 6);
        $layout = $this->createMock(GridLayout::class);
        $layout->expects(self::exactly(2))->method('getGridByCountryId')->willReturnMap([
            ['DE', $germanGrid],
            ['NL', $dutchGrid],
        ]);
        $layouts = [
            'default_grid' => $layout,
            'alternate' => new GridLayout('alternate', 'Alternate', 99, 6, 6, [$alternateGrid]),
        ];
        $xmlConfig = $this->createStub(XmlConfig::class);
        $xmlConfig->method('getGridLayout')->willReturnCallback(
            static function (string $name) use (&$layouts): GridLayout {
                return $layouts[$name];
            }
        );

        $shippingAddress = (new ReflectionClass(Address::class))->newInstanceWithoutConstructor();
        $shippingAddress->setCountryId('DE');
        $quote = $this->createStub(Quote::class);
        $quote->method('getShippingAddress')->willReturn($shippingAddress);
        $session = $this->createStub(Session::class);
        $session->method('getQuoteId')->willReturn(42);
        $checkoutState = $this->createStub(CheckoutState::class);
        $checkoutState->method('getCheckoutSession')->willReturn($session);
        $checkoutState->method('getQuote')->willReturn($quote);

        $config = new Config(
            $checkoutState,
            $this->createStub(ScopeConfigInterface::class),
            $this->createStub(Manager::class),
            $xmlConfig,
            new LayoutConfig(),
        );
        $block = (new ReflectionClass(Template::class))->newInstanceWithoutConstructor();

        $block->setData('grid_layout', 'default_grid');
        self::assertSame($germanGrid, $config->getGrid($block));
        $shippingAddress->setCountryId('NL');
        self::assertSame($dutchGrid, $config->getGrid($block));
        $shippingAddress->setCountryId('DE');
        self::assertSame($germanGrid, $config->getGrid($block));

        $block->setData('grid_layout', 'alternate');
        self::assertSame($alternateGrid, $config->getGrid($block));
        $block->setData('grid_layout', 'default_grid');
        $layouts['default_grid'] = new GridLayout('default_grid', 'Updated', 99, 6, 6, [$updatedGrid]);
        self::assertSame($updatedGrid, $config->getGrid($block));
    }

    #[DataProvider('getVatIdSettings')]
    public function testIsVatIdEnabled(string $taxvatShow, string $storefrontVisibility, bool $expected): void
    {
        $scopeConfig = $this->createStub(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnMap([
            ['customer/address/taxvat_show', ScopeInterface::SCOPE_STORE, null, $taxvatShow],
            ['customer/create_account/vat_frontend_visibility', ScopeInterface::SCOPE_STORE, null, $storefrontVisibility],
        ]);

        $config = new Config(
            $this->createStub(CheckoutState::class),
            $scopeConfig,
            $this->createStub(Manager::class),
            $this->createStub(XmlConfig::class),
            new LayoutConfig(),
        );

        $this->assertSame($expected, $config->isVatIdEnabled());
    }

    public static function getVatIdSettings(): array
    {
        return [
            ['', '0', false],
            ['0', '0', false],
            ['opt', '0', true],
            ['req', '0', true],
            ['', '1', true],
            ['req', '1', true],
        ];
    }
}
