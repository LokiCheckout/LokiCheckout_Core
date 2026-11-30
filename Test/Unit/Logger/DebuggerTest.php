<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Logger;

use LokiCheckout\Core\Config\Config;
use LokiCheckout\Core\Logger\Debugger;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class DebuggerTest extends TestCase
{
    public function testDisabledDebuggingDoesNotLog(): void
    {
        $config = $this->createMock(Config::class);
        $config->method('isDebug')->willReturn(false);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->never())->method('notice');

        self::assertFalse((new Debugger($config, $logger))->debug('Checkout state', ['step' => 'shipping']));
    }

    public function testEnabledDebuggingLogsAMessageWithoutEmptyData(): void
    {
        $config = $this->createMock(Config::class);
        $config->method('isDebug')->willReturn(true);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('notice')->with('Checkout state');

        self::assertTrue((new Debugger($config, $logger))->debug('Checkout state', []));
    }

    public function testEnabledDebuggingIncludesSuppliedData(): void
    {
        $config = $this->createMock(Config::class);
        $config->method('isDebug')->willReturn(true);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('notice')->with("Checkout state: 'shipping'");

        self::assertTrue((new Debugger($config, $logger))->debug('Checkout state', 'shipping'));
    }
}
