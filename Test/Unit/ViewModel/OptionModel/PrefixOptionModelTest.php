<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\ViewModel\OptionModel;

use Loki\Components\Component\ComponentViewModelInterface;
use LokiCheckout\Core\ViewModel\OptionModel\PrefixOptionModel;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\TestCase;

final class PrefixOptionModelTest extends TestCase
{
    public function testNormalizesAndDeduplicatesTheStoreConfiguredPrefixes(): void
    {
        $config = $this->createMock(ScopeConfigInterface::class);
        $config->expects($this->once())->method('getValue')
            ->with('customer/address/prefix_options', ScopeInterface::SCOPE_STORE)
            ->willReturn(" Dr. ; ; 0 ; Ms. ; Dr.\t; Prof. ");

        self::assertSame(
            ['Dr.' => 'Dr.', 'Ms.' => 'Ms.', 'Prof.' => 'Prof.'],
            (new PrefixOptionModel($config))->getOptions($this->createMock(ComponentViewModelInterface::class))
        );
    }

    public function testReturnsNoOptionsWhenConfigurationIsMissing(): void
    {
        $config = $this->createMock(ScopeConfigInterface::class);
        $config->method('getValue')->willReturn(null);

        self::assertSame(
            [],
            (new PrefixOptionModel($config))->getOptions($this->createMock(ComponentViewModelInterface::class))
        );
    }
}
