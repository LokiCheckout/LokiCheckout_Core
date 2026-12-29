<?php declare(strict_types=1);

namespace LokiCheckout\Core\Step\FinalStep;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\UrlFactory;

/**
 * Single-use token that protects the finalize URL. Unlike the form key, this token is safe to
 * hand to a third party (like a PSP using it as return URL), because it only authorizes the
 * finalize action once, is rotated after use and expires after its lifetime.
 */
class FinalizeToken
{
    public const PARAM_NAME = 'token';
    private const SESSION_KEY = 'loki_checkout_finalize_token';
    private const SESSION_KEY_CREATED_AT = 'loki_checkout_finalize_token_created_at';

    /**
     * @param int $lifetime Lifetime of a token in seconds
     */
    public function __construct(
        private readonly CheckoutSession $checkoutSession,
        private readonly UrlFactory $urlFactory,
        private readonly int $lifetime = 3600,
    ) {
    }

    public function getToken(): string
    {
        $token = (string)$this->checkoutSession->getData(self::SESSION_KEY);
        if ($token !== '' && false === $this->isExpired()) {
            return $token;
        }

        $token = bin2hex(random_bytes(32));
        $this->checkoutSession->setData(self::SESSION_KEY, $token);
        $this->checkoutSession->setData(self::SESSION_KEY_CREATED_AT, time());

        return $token;
    }

    public function getUrl(array $params = []): string
    {
        $params[self::PARAM_NAME] = $this->getToken();

        return $this->urlFactory->create()->getUrl('loki_checkout/index/finalize', ['_query' => $params]);
    }

    public function isValid(string $token): bool
    {
        return $this->matchesSessionToken($token) && !$this->isExpired();
    }

    /**
     * Validate and consume the token
     */
    public function validate(string $token): bool
    {
        if (!$this->matchesSessionToken($token)) {
            return false;
        }

        $expired = $this->isExpired();
        $this->checkoutSession->unsetData(self::SESSION_KEY);
        $this->checkoutSession->unsetData(self::SESSION_KEY_CREATED_AT);

        return false === $expired;
    }

    private function matchesSessionToken(string $token): bool
    {
        $sessionToken = (string)$this->checkoutSession->getData(self::SESSION_KEY);

        return $sessionToken !== '' && $token !== '' && hash_equals($sessionToken, $token);
    }

    private function isExpired(): bool
    {
        $createdAt = (int)$this->checkoutSession->getData(self::SESSION_KEY_CREATED_AT);
        if ($createdAt === 0) {
            return true;
        }

        return (time() - $createdAt) > $this->lifetime;
    }
}
