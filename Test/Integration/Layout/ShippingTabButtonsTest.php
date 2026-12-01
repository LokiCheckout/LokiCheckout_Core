<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Layout;

use Magento\Framework\View\DesignInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

#[AppArea('frontend')]
final class ShippingTabButtonsTest extends TestCase
{
    private const TEMPLATE = 'LokiCheckout_Core::checkout/shipping/shipping-method/tab-buttons.phtml';

    public function testButtonsRenderWithoutBadges(): void
    {
        $html = $this->render([]);

        $this->assertStringContainsString('data-tab-id="delivery-dates"', $html);
        $this->assertStringContainsString('data-tab-id="locations"', $html);
        $this->assertStringNotContainsString('Most sustainable', $html);
    }

    public function testBadgeIsRenderedInsideMatchingButtonOnly(): void
    {
        $html = $this->render(['locations' => 'Most sustainable']);

        [$deliveryPart, $locationsPart] = explode('data-tab-id="locations"', $html, 2);

        $this->assertSame(1, substr_count($html, 'Most sustainable'));
        $this->assertStringNotContainsString('Most sustainable', $deliveryPart);
        $this->assertStringContainsString('Most sustainable', $locationsPart);
    }

    public function testBadgeIsEscaped(): void
    {
        $html = $this->render(['locations' => '<script>alert(1)</script>']);

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    private function render(array $badges): string
    {
        $om = Bootstrap::getObjectManager();
        $om->get(DesignInterface::class)->setDesignTheme('Magento/luma', 'frontend');

        /** @var Template $block */
        $block = $om->create(LayoutInterface::class)->createBlock(
            Template::class,
            'loki-checkout.shipping.buttons',
            ['data' => [
                'template' => self::TEMPLATE,
                'buttons' => ['delivery-dates' => 'Delivery', 'locations' => 'Pickup'],
                'badges' => $badges,
            ]]
        );

        return (string)$block->toHtml();
    }
}
