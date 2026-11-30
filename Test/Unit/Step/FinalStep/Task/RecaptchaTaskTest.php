<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Step\FinalStep\Task;

use Loki\Components\Exception\RedirectException;
use LokiCheckout\Core\Recaptcha\Config;
use LokiCheckout\Core\Recaptcha\FormId;
use LokiCheckout\Core\Recaptcha\Guard;
use LokiCheckout\Core\Step\FinalStep\Task\RecaptchaTask;
use LokiCheckout\Core\Test\Unit\Stub\CheckoutSessionDataStub;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Url;
use Magento\Framework\UrlFactory;
use Magento\Quote\Model\Quote;
use PHPUnit\Framework\TestCase;

final class RecaptchaTaskTest extends TestCase
{
    public function testValidPlaceOrderPassDoesNotRedirectOrAddAnError(): void
    {
        $config = $this->createMock(Config::class);
        $config->method('isEnabledFor')->with(FormId::PLACE_ORDER)->willReturn(true);
        $guard = new Guard($config, CheckoutSessionDataStub::create());
        $guard->markPassed(FormId::PLACE_ORDER);
        $messages = $this->createMock(ManagerInterface::class);
        $messages->expects($this->never())->method('addErrorMessage');
        $urlFactory = $this->createMock(UrlFactory::class);
        $urlFactory->expects($this->never())->method('create');

        (new RecaptchaTask($config, $guard, $messages, $urlFactory))->beforePlaceOrder($this->createMock(Quote::class));
    }

    public function testMissingPlaceOrderPassAddsTheConfiguredErrorAndRedirectsToCheckout(): void
    {
        $config = $this->createMock(Config::class);
        $config->method('isEnabledFor')->with(FormId::PLACE_ORDER)->willReturn(true);
        $config->method('getValidationFailureMessage')->willReturn('Please verify the CAPTCHA.');
        $guard = new Guard($config, CheckoutSessionDataStub::create());
        $messages = $this->createMock(ManagerInterface::class);
        $messages->expects($this->once())->method('addErrorMessage')->with('Please verify the CAPTCHA.');
        $url = $this->createMock(Url::class);
        $url->expects($this->once())->method('getUrl')->with('checkout')->willReturn('https://example.com/checkout/');
        $urlFactory = $this->createMock(UrlFactory::class);
        $urlFactory->method('create')->willReturn($url);
        $task = new RecaptchaTask($config, $guard, $messages, $urlFactory);

        try {
            $task->beforePlaceOrder($this->createMock(Quote::class));
            self::fail('Expected a checkout redirect');
        } catch (RedirectException $exception) {
            self::assertSame('https://example.com/checkout/', $exception->getUrl());
        }
    }
}
