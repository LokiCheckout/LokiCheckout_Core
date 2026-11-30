<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Component\Checkout\Other\Agreements;

use Loki\Components\Component\AbstractComponentContext;
use Loki\Components\Component\ComponentInterface;
use LokiCheckout\Core\Component\Checkout\Other\Agreements\AgreementsViewModel;
use LokiCheckout\Core\Component\Checkout\Step\StepViewModelInterface;
use LokiCheckout\Core\Step\StepNavigator;
use LokiCheckout\Core\Util\Component\StepProvider;
use Magento\Framework\View\Element\Template;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AgreementsViewModelTest extends TestCase
{
    #[DataProvider('getStepCases')]
    public function testGetStep(string $providedStep, string $expectedStep): void
    {
        $stepProvider = $this->createMock(StepProvider::class);
        $stepProvider->method('getStep')->willReturn($providedStep);

        $lastStep = $this->createMock(StepViewModelInterface::class);
        $lastStep->method('getCode')->willReturn('billing');

        $stepNavigator = $this->createMock(StepNavigator::class);
        $stepNavigator->method('getLastStep')->willReturn($lastStep);

        $context = new AbstractComponentContext([], [
            'stepProvider' => $stepProvider,
            'stepNavigator' => $stepNavigator,
        ]);

        $component = $this->createMock(ComponentInterface::class);
        $component->method('getContext')->willReturn($context);

        $viewModel = new AgreementsViewModel();
        $viewModel->setComponent($component);
        $viewModel->setBlock($this->createMock(Template::class));

        $this->assertSame($expectedStep, $viewModel->getStep());
    }

    public static function getStepCases(): array
    {
        return [
            'agreements inside a step belong to that step' => ['shipping', 'shipping'],
            'agreements outside of any step only block the last step' => ['none', 'billing'],
        ];
    }
}
