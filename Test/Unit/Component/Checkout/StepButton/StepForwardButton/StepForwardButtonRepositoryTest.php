<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Component\Checkout\StepButton\StepForwardButton;

use Loki\Components\Component\ComponentInterface;
use Loki\Components\Util\SkipValidation;
use LokiCheckout\Core\Component\Base\Generic\CheckoutContext;
use LokiCheckout\Core\Component\Checkout\StepButton\StepForwardButton\StepForwardButtonRepository;
use LokiCheckout\Core\Exception\UnknownStepException;
use LokiCheckout\Core\Step\StepNavigator;
use Magento\Framework\Message\ManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class StepForwardButtonRepositoryTest extends TestCase
{
    public function testReturnsNullWhenThereIsNoNextStep(): void
    {
        $stepNavigator = $this->createMock(StepNavigator::class);
        $stepNavigator->expects($this->once())->method('getNextStep')->willThrowException(new UnknownStepException());
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->never())->method('error');
        $repository = new StepForwardButtonRepository($logger);
        $this->setContext($repository, new CheckoutContext(dependencies: ['stepNavigator' => $stepNavigator]));

        self::assertNull($repository->getValue());
    }

    public function testFailedNavigationReportsAnErrorWithoutSkippingValidation(): void
    {
        $exception = new UnknownStepException();
        $stepNavigator = $this->createMock(StepNavigator::class);
        $stepNavigator->expects($this->once())->method('setNextStep')->willThrowException($exception);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error')->with($exception);
        $messages = $this->createMock(ManagerInterface::class);
        $messages->expects($this->once())->method('addErrorMessage')
            ->with(__('Unable to continue to the next step'));
        $skipValidation = $this->createMock(SkipValidation::class);
        $skipValidation->expects($this->never())->method('setSkipValidation');
        $repository = new StepForwardButtonRepository($logger);
        $this->setContext($repository, new CheckoutContext(dependencies: [
            'stepNavigator' => $stepNavigator,
            'messageManager' => $messages,
            'skipValidation' => $skipValidation,
        ]));

        $repository->saveValue(null);
    }

    private function setContext(StepForwardButtonRepository $repository, CheckoutContext $context): void
    {
        $component = $this->createMock(ComponentInterface::class);
        $component->method('getContext')->willReturn($context);
        $repository->setComponent($component);
    }
}
