<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Component\Checkout\StepButton\StepBackwardButton;

use Loki\Components\Component\ComponentInterface;
use LokiCheckout\Core\Component\Base\Generic\CheckoutContext;
use LokiCheckout\Core\Component\Checkout\StepButton\StepBackwardButton\StepBackwardButtonRepository;
use LokiCheckout\Core\Exception\UnknownStepException;
use LokiCheckout\Core\Step\StepNavigator;
use Magento\Framework\Message\ManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class StepBackwardButtonRepositoryTest extends TestCase
{
    public function testReturnsNullWhenThereIsNoPreviousStep(): void
    {
        $stepNavigator = $this->createMock(StepNavigator::class);
        $stepNavigator->expects($this->once())->method('getPreviousStep')
            ->willThrowException(new UnknownStepException());
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->never())->method('error');
        $component = $this->createMock(ComponentInterface::class);
        $component->method('getContext')->willReturn(new CheckoutContext(dependencies: [
            'stepNavigator' => $stepNavigator,
        ]));
        $repository = new StepBackwardButtonRepository($logger);
        $repository->setComponent($component);

        self::assertNull($repository->getValue());
    }

    public function testFailedNavigationLogsAndReportsAnError(): void
    {
        $exception = new UnknownStepException();
        $stepNavigator = $this->createMock(StepNavigator::class);
        $stepNavigator->expects($this->once())->method('setPreviousStep')->willThrowException($exception);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error')->with($exception);
        $messages = $this->createMock(ManagerInterface::class);
        $messages->expects($this->once())->method('addErrorMessage')
            ->with(__('Unable to go back to the previous step'));
        $component = $this->createMock(ComponentInterface::class);
        $component->method('getContext')->willReturn(new CheckoutContext(dependencies: [
            'stepNavigator' => $stepNavigator,
            'messageManager' => $messages,
        ]));
        $repository = new StepBackwardButtonRepository($logger);
        $repository->setComponent($component);

        $repository->saveValue(null);
    }
}
