<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Plugin;

use LokiCheckout\Core\Plugin\CleanCompositeConfigProviderPlugin;
use Magento\Checkout\Model\CompositeConfigProvider;
use Magento\Framework\App\ObjectManager;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use PHPUnit\Framework\TestCase;

#[AppArea('frontend')]
class CleanCompositeConfigProviderPluginTest extends TestCase
{
    #[Config('loki_checkout/general/enable', 1, 'store', 'default')]
    public function testPostCodesAreRemoved(): void
    {
        $subject = ObjectManager::getInstance()->get(CleanCompositeConfigProviderPlugin::class);
        $provider = ObjectManager::getInstance()->get(CompositeConfigProvider::class);

        $config = ['postCodes' => ['NL' => []], 'other' => 'value'];
        $result = $subject->afterGetConfig($provider, $config);

        $this->assertArrayNotHasKey('postCodes', $result);
        $this->assertSame('value', $result['other']);
    }

    #[Config('loki_checkout/general/enable', 0, 'store', 'default')]
    public function testPostCodesArePreservedForMagentoCheckout(): void
    {
        $subject = ObjectManager::getInstance()->get(CleanCompositeConfigProviderPlugin::class);
        $provider = ObjectManager::getInstance()->get(CompositeConfigProvider::class);
        $config = ['postCodes' => ['NL' => []], 'other' => 'value'];

        $this->assertSame($config, $subject->afterGetConfig($provider, $config));
    }

    public function testConfigWithoutPostCodesIsUnchanged(): void
    {
        $subject = ObjectManager::getInstance()->get(CleanCompositeConfigProviderPlugin::class);
        $provider = ObjectManager::getInstance()->get(CompositeConfigProvider::class);

        $config = ['foo' => 'bar'];
        $result = $subject->afterGetConfig($provider, $config);

        $this->assertSame($config, $result);
    }
}
