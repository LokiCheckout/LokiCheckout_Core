<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\ViewModel;

use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use LokiCheckout\Core\ViewModel\CheckoutConfig;
use Magento\Checkout\Model\CompositeConfigProvider;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\ObjectManager;

#[AppArea('frontend')]
final class CheckoutConfigTest extends LokiCheckoutTestCase
{
    public function testConfigRoundTripsWithoutLiteralHtmlSensitiveCharacters(): void
    {
        /** @var ObjectManager $objectManager */
        $objectManager = ObjectManager::getInstance();
        $config = ['label' => 'Shops <online> & "in store" or \'pickup\'', 'enabled' => true];
        $provider = $this->createStub(CompositeConfigProvider::class);
        $provider->method('getConfig')->willReturn($config);
        $objectManager->addSharedInstance($provider, CompositeConfigProvider::class);
        try {
            $viewModel = $objectManager->create(CheckoutConfig::class);
            self::assertInstanceOf(CheckoutConfig::class, $viewModel);
            $json = $viewModel->getJsonConfig();

            self::assertSame($config, json_decode($json, true, flags: JSON_THROW_ON_ERROR));
            foreach (['\u003C', '\u003E', '\u0026', '\u0022', '\u0027'] as $escaped) {
                self::assertStringContainsString($escaped, $json);
            }
        } finally {
            $objectManager->removeSharedInstance(CompositeConfigProvider::class);
        }
    }
}
