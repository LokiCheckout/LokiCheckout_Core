<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\ViewModel;

use LokiCheckout\Core\Payment\Icon\IconResolverContext;
use LokiCheckout\Core\Payment\Icon\IconResolverContextFactory;
use LokiCheckout\Core\Payment\Icon\IconResolverInterface;
use LokiCheckout\Core\Payment\Icon\IconResolverListing;
use LokiCheckout\Core\Util\Html\IconSanitizer;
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

        $viewModel = new PaymentMethodIcon(
            new IconResolverListing([$resolver]),
            $factory,
            new IconSanitizer(),
            false
        );
        self::assertSame('', $viewModel->getIcon('checkmo'));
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
        $viewModel = new PaymentMethodIcon(
            new IconResolverListing([$declined, $matched, $unused]),
            $factory,
            new IconSanitizer()
        );

        self::assertSame('<svg/>', $viewModel->getIcon('checkmo', $attributes));
    }

    public function testSanitizesTheResolvedIcon(): void
    {
        $factory = $this->createMock(IconResolverContextFactory::class);
        $factory->method('create')->willReturn($this->createMock(IconResolverContext::class));
        $resolver = $this->createMock(IconResolverInterface::class);
        $resolver->method('resolve')->willReturn('<img src="x" onerror="alert(1)"><script>alert(1)</script>');

        $viewModel = new PaymentMethodIcon(new IconResolverListing([$resolver]), $factory, new IconSanitizer());
        self::assertSame('<img src="x">', $viewModel->getIcon('checkmo'));
    }

    public function testReturnsAnEmptyStringWhenNoIconIsResolved(): void
    {
        $context = $this->createMock(IconResolverContext::class);
        $factory = $this->createMock(IconResolverContextFactory::class);
        $factory->method('create')->willReturn($context);
        $resolver = $this->createMock(IconResolverInterface::class);
        $resolver->expects($this->once())->method('resolve')->with($context)->willReturn(false);

        $viewModel = new PaymentMethodIcon(new IconResolverListing([$resolver]), $factory, new IconSanitizer());
        self::assertSame('', $viewModel->getIcon('missing'));
    }
}
