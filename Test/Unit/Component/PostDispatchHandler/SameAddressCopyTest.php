<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Component\PostDispatchHandler;

use LokiCheckout\Core\Component\PostDispatchHandler\SameAddressCopy;
use LokiCheckout\Core\Util\SameAddressService;
use PHPUnit\Framework\TestCase;

final class SameAddressCopyTest extends TestCase
{
    public function testCopiesTheAddressWhenTheSameAddressIsSelected(): void
    {
        $service = $this->createMock(SameAddressService::class);
        $service->method('isSame')->willReturn(true);
        $service->expects($this->once())->method('copyAddressToAddress');

        (new SameAddressCopy($service))->execute();
    }

    public function testDoesNotCopyWhenDifferentAddressesAreSelected(): void
    {
        $service = $this->createMock(SameAddressService::class);
        $service->method('isSame')->willReturn(false);
        $service->expects($this->never())->method('copyAddressToAddress');

        (new SameAddressCopy($service))->execute();
    }
}
