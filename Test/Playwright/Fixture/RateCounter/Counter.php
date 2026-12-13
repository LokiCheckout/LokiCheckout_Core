<?php
declare(strict_types=1);

namespace Benchmark\RateCounter;

use Magento\Framework\App\Request\Http as Request;
use Magento\Framework\App\Response\Http as Response;
use Magento\OfflineShipping\Model\Carrier\Flatrate;
use Magento\Shipping\Model\Shipping;

class Counter
{
    private int $collections = 0;
    private int $flatRateCalls = 0;

    public function __construct(
        private readonly Request $request,
        private readonly Response $response
    ) {
    }

    public function beforeCollectRates(Shipping|Flatrate $subject): void
    {
        if ($this->request->getHeader('X-Checkout-Benchmark') !== '1') {
            return;
        }

        if ($subject instanceof Shipping) {
            $this->response->setHeader('X-Rate-Collections', (string)++$this->collections, true);
        } else {
            $this->response->setHeader('X-Flat-Rate-Calls', (string)++$this->flatRateCalls, true);
        }
    }
}
