<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use LokiCheckout\Core\Step\FinalStep\FinalizeToken;
use LokiCheckout\Core\Test\Unit\Stub\CheckoutSessionDataStub;
use Magento\Framework\UrlFactory;
use PHPUnit\Framework\TestCase;

final class FinalizeTokenTest extends TestCase
{
    use TestTrait;

    public function testTokenIsStableAndCanBeUsedOnlyOnce(): void
    {
        $this->forAll(Generators::seq(Generators::string()))->then(function (array $guesses): void {
            $finalizeToken = $this->createFinalizeToken(CheckoutSessionDataStub::create());
            $token = $finalizeToken->getToken();

            foreach ($guesses as $guess) {
                self::assertFalse($finalizeToken->validate($guess));
            }

            self::assertSame($token, $finalizeToken->getToken());
            self::assertTrue($finalizeToken->isValid($token));
            self::assertTrue($finalizeToken->validate($token));
            self::assertFalse($finalizeToken->validate($token));
            self::assertNotSame($token, $finalizeToken->getToken());
        });
    }

    public function testExpiredTokenIsRejectedAndRotated(): void
    {
        $this->forAll(Generators::choose(1, 86400), Generators::choose(2, 86400))
            ->then(function (int $lifetime, int $overdue): void {
                $session = CheckoutSessionDataStub::create();
                $finalizeToken = $this->createFinalizeToken($session, $lifetime);
                $token = $finalizeToken->getToken();
                $session->setData('loki_checkout_finalize_token_created_at', time() - $lifetime - $overdue);

                self::assertFalse($finalizeToken->isValid($token));
                self::assertNotSame($token, $finalizeToken->getToken());
                self::assertFalse($finalizeToken->isValid($token));
            });
    }

    private function createFinalizeToken(CheckoutSessionDataStub $session, int $lifetime = 3600): FinalizeToken
    {
        return new FinalizeToken($session, $this->createStub(UrlFactory::class), $lifetime);
    }
}
