<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\ViewModel;

use LokiCheckout\Core\Payment\Icon\IconResolverContext;
use LokiCheckout\Core\Payment\Icon\IconResolverContextFactory;
use LokiCheckout\Core\Payment\Icon\IconResolverInterface;
use LokiCheckout\Core\Payment\Icon\IconResolverListing;
use LokiCheckout\Core\ViewModel\PaymentMethodIcon;
use PHPUnit\Framework\TestCase;

final class PaymentMethodIconTest extends TestCase
{
    public function testDisabledIconsDoNotCreateAContextOrRunResolvers(): void
    {
        $factory = $this->createMock(IconResolverContextFactory::class);
        $factory->expects($this->never())->method('create');
        $resolver = $this->createMock(IconResolverInterface::class);
        $resolver->expects($this->never())->method('resolve');

        self::assertSame('', (new PaymentMethodIcon(new IconResolverListing([$resolver]), $factory, false))
            ->getIcon('checkmo'));
    }

    public function testReturnsTheFirstResolvedIconAndPassesThroughTheCodeAndAttributes(): void
    {
        $attributes = ['class' => 'payment-icon'];
        $context = $this->createMock(IconResolverContext::class);
        $factory = $this->createMock(IconResolverContextFactory::class);
        $factory->expects($this->once())->method('create')
            ->with(['paymentMethodCode' => 'checkmo', 'attributes' => $attributes])
            ->willReturn($context);
        $declined = $this->createMock(IconResolverInterface::class);
        $declined->expects($this->once())->method('resolve')->with($context)->willReturn(false);
        $matched = $this->createMock(IconResolverInterface::class);
        $matched->expects($this->once())->method('resolve')->with($context)->willReturn('<svg></svg>');
        $unused = $this->createMock(IconResolverInterface::class);
        $unused->expects($this->never())->method('resolve');
        $viewModel = new PaymentMethodIcon(new IconResolverListing([$declined, $matched, $unused]), $factory);

        self::assertSame('<svg></svg>', $viewModel->getIcon('checkmo', $attributes));
    }

    public function testReturnsAnEmptyStringWhenNoIconIsResolved(): void
    {
        $context = $this->createMock(IconResolverContext::class);
        $factory = $this->createMock(IconResolverContextFactory::class);
        $factory->method('create')->willReturn($context);
        $resolver = $this->createMock(IconResolverInterface::class);
        $resolver->expects($this->once())->method('resolve')->with($context)->willReturn(false);

        $viewModel = new PaymentMethodIcon(new IconResolverListing([$resolver]), $factory);
        self::assertSame('', $viewModel->getIcon('missing'));
    }
}
