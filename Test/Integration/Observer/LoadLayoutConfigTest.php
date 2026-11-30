<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Observer;

use LokiCheckout\Core\Config\LayoutConfig;
use LokiCheckout\Core\Observer\LoadLayoutConfig;
use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use Magento\Framework\Event;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Layout;
use Magento\TestFramework\Fixture\AppArea;

#[AppArea('frontend')]
final class LoadLayoutConfigTest extends LokiCheckoutTestCase
{
    public function testLayoutEventLoadsBlockConfigAndObserverIgnoresInvalidLayout(): void
    {
        $objectManager = $this->getObjectManager();
        $layout = $objectManager->create(Layout::class);
        $config = $objectManager->get(LayoutConfig::class);
        $events = $objectManager->get(ManagerInterface::class);
        $observer = $objectManager->get(LoadLayoutConfig::class);
        self::assertInstanceOf(Layout::class, $layout);
        self::assertInstanceOf(LayoutConfig::class, $config);
        self::assertInstanceOf(ManagerInterface::class, $events);
        self::assertInstanceOf(LoadLayoutConfig::class, $observer);
        $path = 'loki_checkout/cart/max_items_visible_count';
        $block = $layout->createBlock(Template::class, LayoutConfig::BLOCK_NAME);
        self::assertInstanceOf(Template::class, $block);
        $block->setData('config', [$path => 3]);

        try {
            $events->dispatch('layout_generate_blocks_after', ['layout' => $layout]);
            self::assertSame(3, $config->getValue($path));
            $observer->execute(new Observer(['event' => new Event(['layout' => 'invalid'])]));
            self::assertTrue($config->has($path));
        } finally {
            $block->setData('config', []);
            $config->loadFromLayout($layout);
        }
    }
}
