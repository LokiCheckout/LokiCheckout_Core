<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Util\Html;

use LokiCheckout\Core\Util\Html\IconSanitizer;
use DOMDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IconSanitizerTest extends TestCase
{
    /**
     * @dataProvider getSafeIcons
     */
    #[DataProvider('getSafeIcons')]
    public function testKeepsSafeIcons(string $icon, string $expected): void
    {
        $this->assertSame($expected, (new IconSanitizer())->sanitize($icon));
    }

    /**
     * @dataProvider getUnsafeIcons
     */
    #[DataProvider('getUnsafeIcons')]
    public function testRemovesUnsafeMarkup(string $icon, string $expected): void
    {
        $this->assertSame($expected, (new IconSanitizer())->sanitize($icon));
    }

    public function testKeepsRealSvgFilesOfThisModule(): void
    {
        $sanitizer = new IconSanitizer();
        $files = glob(dirname(__DIR__, 4) . '/view/frontend/web/images/*.svg') ?: [];
        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $document = new DOMDocument();
            $document->loadXML((string)file_get_contents($file), LIBXML_NONET);
            $svg = (string)$document->saveXML($document->documentElement);
            $expected = trim((string)preg_replace('/<!--.*?-->/s', '', $svg), " \f\n\r\t\v\x00");
            $this->assertSame($expected, $sanitizer->sanitize($svg), $file);
        }
    }

    public static function getSafeIcons(): array
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="25" height="25" x-ignore="">'
            . '<defs><linearGradient id="a"><stop offset="0" stop-color="#fff"/></linearGradient></defs>'
            . '<path d="M0 0h24v24H0z" fill="url(#a)"/><use href="#a"/>'
            . '<animateTransform attributeName="transform" type="rotate" dur="1s"/></svg>';

        return [
            ['', ''],
            [$svg, $svg],
            ['<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<svg viewBox="0 0 1 1"><rect/></svg>',
                '<svg viewBox="0 0 1 1"><rect/></svg>'],
            ['<img src="https://example.com/icon.png" width="25" alt="" loading="lazy" />',
                '<img src="https://example.com/icon.png" width="25" alt="" loading="lazy"/>'],
            ['<img src="/static/icon.png"/><img src="data:image/png;base64,AAAA"/>',
                '<img src="/static/icon.png"/><img src="data:image/png;base64,AAAA"/>'],
            ['<span class="icons"></span>', '<span class="icons"></span>'],
            ['<img src=icon.png>', '<img src="icon.png">'],
        ];
    }

    public static function getUnsafeIcons(): array
    {
        return [
            ['<svg><script>alert(1)</script><path d="M0"/></svg>', '<svg><path d="M0"/></svg>'],
            ['<svg onload="alert(1)"><rect/></svg>', '<svg><rect/></svg>'],
            ['<img src="x" onerror="alert(1)">', '<img src="x">'],
            ['<img src="javascript:alert(1)"/>', '<img/>'],
            ['<img src="data:text/html,x"/>', '<img/>'],
            ['<svg><use xlink:href=" java&#x09;script:alert(1)"/></svg>', '<svg><use/></svg>'],
            ['<svg><a href="https://example.com"><rect/></a></svg>', '<svg/>'],
            ['<svg><foreignObject><iframe src="x"></iframe></foreignObject></svg>', '<svg/>'],
            ['<svg><animate attributeName="href" to="javascript:alert(1)"/></svg>',
                '<svg><animate to="javascript:alert(1)"/></svg>'],
            ['<svg><style>@import url(https://example.com/x.css)</style></svg>', '<svg/>'],
            ['<span style="background:url(javascript:alert(1))">x</span>', '<span>x</span>'],
            ['<div x-data="{}" x-init="alert(1)" @click="alert(1)" :class="x" x-ignore="">t</div>',
                '<div x-ignore="">t</div>'],
            ['"><script>alert(1)</script>', '"&gt;'],
            ['<!DOCTYPE x [<!ENTITY e "boom">]><span>&e;</span>', ']&gt;<span>&amp;e;</span>'],
            ['<iframe src="https://example.com"></iframe>', ''],
        ];
    }
}
