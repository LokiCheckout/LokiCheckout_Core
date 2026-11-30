<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Util;

use LokiCheckout\Core\Util\AddressPreviewFlag;
use PHPUnit\Framework\TestCase;

final class AddressPreviewFlagTest extends TestCase
{
    public function testNestedPreviewStaysActiveUntilTheLastStop(): void
    {
        $flag = new AddressPreviewFlag();
        self::assertFalse($flag->isActive());

        $flag->start();
        $flag->start();
        $flag->stop();
        self::assertTrue($flag->isActive());

        $flag->stop();
        self::assertFalse($flag->isActive());
    }

    public function testUnmatchedStopDoesNotPreventTheNextPreview(): void
    {
        $flag = new AddressPreviewFlag();
        $flag->stop();
        self::assertFalse($flag->isActive());

        $flag->start();
        self::assertTrue($flag->isActive());
    }
}
