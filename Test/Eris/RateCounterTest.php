<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Eris;

use Benchmark\RateCounter\Counter;
use Eris\Generators;
use Eris\TestTrait;
use Magento\Framework\App\Request\Http as Request;
use Magento\Framework\App\Response\Http as Response;
use Magento\OfflineShipping\Model\Carrier\Flatrate;
use Magento\Shipping\Model\Shipping;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Playwright/Fixture/RateCounter/Counter.php';

final class RateCounterTest extends TestCase
{
    use TestTrait;

    public function testOnlyMarkedCallsContributeToIndependentCounts(): void
    {
        $shipping = $this->createStub(Shipping::class);
        $carrier = $this->createStub(Flatrate::class);
        $this->forAll(Generators::choose(1, 10), Generators::choose(1, 10))
            ->then(function (int $rounds, int $calls) use ($shipping, $carrier): void {
                $request = $this->createStub(Request::class);
                $marked = false;
                $request->method('getHeader')->willReturnCallback(function ($name) use (&$marked) {
                    self::assertSame('X-Checkout-Benchmark', $name);
                    return $marked ? '1' : false;
                });
                $headers = [];
                $response = $this->createStub(Response::class);
                $response->method('setHeader')->willReturnCallback(
                    function ($name, $value, $replace) use (&$headers, $response) {
                        self::assertTrue($replace);
                        $headers[$name] = $value;
                        return $response;
                    }
                );
                $counter = new Counter($request, $response);
                $counter->beforeCollectRates($shipping);
                self::assertSame([], $headers);
                $marked = true;
                for ($i = 0; $i < $rounds; $i++) {
                    $counter->beforeCollectRates($shipping);
                    for ($j = 0; $j < $calls; $j++) {
                        $counter->beforeCollectRates($carrier);
                    }
                }
                self::assertSame((string)$rounds, $headers['X-Rate-Collections']);
                self::assertSame((string)($calls * $rounds), $headers['X-Flat-Rate-Calls']);
            });
    }
}
