<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Component\Checkout\Address\VatId;

use Loki\Components\Component\ComponentInterface;
use Loki\Components\Test\Unit\Mock\ComponentContextMock;
use LokiCheckout\Core\Component\Checkout\Address\VatId\VatIdViewModel;
use LokiCheckout\Core\Config\Config;
use LokiCheckout\Core\Util\Component\AddressStateProvider;
use LokiCheckout\Core\ViewModel\State\AddressStateInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\View\Element\Template;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class VatIdViewModelTest extends TestCase
{
    use ComponentContextMock;

    #[DataProvider('getRenderingCases')]
    public function testIsAllowRendering(bool $enabled, bool $onlyForCompany, ?string $company, bool $expected): void
    {
        $viewModel = $this->getViewModel($enabled, $onlyForCompany, $company, '');

        $this->assertSame($expected, $viewModel->isAllowRendering());
    }

    public static function getRenderingCases(): array
    {
        return [
            'disabled' => [false, false, 'Acme', false],
            'disabled, company only' => [false, true, 'Acme', false],
            'enabled' => [true, false, null, true],
            'company only, no company' => [true, true, null, false],
            'company only, empty company' => [true, true, '', false],
            'company only, company' => [true, true, 'Acme', true],
        ];
    }

    #[DataProvider('getRequiredCases')]
    public function testIsRequired(string $taxvatShow, bool $expected): void
    {
        $viewModel = $this->getViewModel(true, false, null, $taxvatShow);

        $this->assertSame($expected, $viewModel->isRequired());
    }

    public static function getRequiredCases(): array
    {
        return [['req', true], ['opt', false], ['', false]];
    }

    private function getViewModel(
        bool $enabled,
        bool $onlyForCompany,
        ?string $company,
        string $taxvatShow
    ): VatIdViewModel {
        $config = $this->createMock(Config::class);
        $config->method('isVatIdEnabled')->willReturn($enabled);
        $config->method('enableVatIdOnlyForCompany')->willReturn($onlyForCompany);

        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturn($taxvatShow);

        $addressState = $this->createMock(AddressStateInterface::class);
        $addressState->method('get')->willReturn($company);
        $addressStateProvider = $this->createMock(AddressStateProvider::class);
        $addressStateProvider->method('getAddressState')->willReturn($addressState);

        $component = $this->createMock(ComponentInterface::class);
        $component->method('getContext')->willReturn($this->getComponentContextMock([
            'getModuleConfig' => $config,
            'getScopeConfig' => $scopeConfig,
            'getAddressStateProvider' => $addressStateProvider,
        ]));

        $block = $this->getMockBuilder(Template::class)
            ->disableOriginalConstructor()
            ->onlyMethods([])
            ->getMock();
        $block->setData('is_required', false);

        $viewModel = new VatIdViewModel();
        $viewModel->setComponent($component);
        $viewModel->setBlock($block);

        return $viewModel;
    }
}
