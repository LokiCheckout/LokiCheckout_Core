<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Config;

use LokiCheckout\Core\Config\XmlConfig;
use Magento\Framework\Config\CacheInterface;
use Magento\Framework\Config\ReaderInterface;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\TestCase;

class XmlConfigTest extends TestCase
{
    public function testNamedLookupsReuseObjectsFromTheMaps(): void
    {
        $config = $this->createXmlConfig();

        $skin = $config->getSkin('default');
        $layout = $config->getGridLayouts()['default_grid'];

        self::assertSame($skin, $config->getSkins()['default']);
        self::assertSame($layout, $config->getGridLayout('default_grid'));
    }

    public function testMergeAndResetRefreshBothMaps(): void
    {
        $config = $this->createXmlConfig();

        self::assertSame('Original', $config->getSkin('default')->getLabel());
        self::assertSame('Original', $config->getGridLayout('default_grid')->getLabel());

        $config->merge([
            'skins' => ['default' => ['label' => 'Updated']],
            'gridLayouts' => ['default_grid' => ['label' => 'Updated']],
        ]);

        self::assertSame('Updated', $config->getSkin('default')->getLabel());
        self::assertSame('Updated', $config->getGridLayout('default_grid')->getLabel());

        $config->reset();

        self::assertSame([], $config->getSkins());
        self::assertSame([], $config->getGridLayouts());
    }

    private function createXmlConfig(): XmlConfig
    {
        $reader = $this->createStub(ReaderInterface::class);
        $reader->method('read')->willReturnOnConsecutiveCalls([
            'skins' => ['default' => ['name' => 'default', 'label' => 'Original', 'steps' => []]],
            'gridLayouts' => ['default_grid' => [
                'label' => 'Original',
                'defaultSortOrder' => 99,
                'defaultColSpan' => 6,
                'defaultMdColSpan' => 6,
                'grids' => [],
            ]],
        ], []);

        $cache = $this->createStub(CacheInterface::class);
        $cache->method('load')->willReturn(false);

        return new XmlConfig($reader, $cache, 'loki_checkout', new Json());
    }
}
