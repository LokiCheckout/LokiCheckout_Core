<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Config\XmlConfig;

use DOMDocument;
use LokiCheckout\Core\Config\XmlConfig\Converter;
use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use Magento\TestFramework\Fixture\AppArea;
use RuntimeException;

#[AppArea('frontend')]
final class ConverterTest extends LokiCheckoutTestCase
{
    public function testConvertsLegacyThemesAndGridsWithInheritedBlocks(): void
    {
        $xml = new DOMDocument();
        self::assertTrue($xml->loadXML(<<<'XML'
            <config>
                <themes><theme name="legacy" label="Legacy"><steps>
                    <step name="shipping" blockName="checkout.shipping" sortOrder="20"/>
                </steps></theme></themes>
                <skins><skin name="modern" label="Modern" parent="legacy"/></skins>
                <grid_layouts><grid_layout name="custom" defaultSortOrder="5">
                    <grid name="default">
                        <block alias="city"/>
                        <block alias="postcode" sortOrder="10" colSpan="8"/>
                    </grid>
                    <grid name="nl" countryId="NL" parent="default">
                        <block alias="postcode" sortOrder="15" colSpan="4" mdColSpan="2"/>
                    </grid>
                </grid_layout></grid_layouts>
            </config>
            XML));

        $converted = $this->getConverter()->convert($xml);
        $skins = $converted['skins'];
        self::assertIsArray($skins);
        $legacy = $skins['legacy'];
        $modern = $skins['modern'];
        self::assertIsArray($legacy);
        self::assertIsArray($modern);
        $steps = $legacy['steps'];
        self::assertIsArray($steps);

        self::assertSame([
            'name' => 'shipping',
            'blockName' => 'checkout.shipping',
            'sortOrder' => 20,
        ], $steps[0]);
        self::assertSame('legacy', $modern['parent']);
        $layouts = $converted['gridLayouts'];
        self::assertIsArray($layouts);
        $custom = $layouts['custom'];
        self::assertIsArray($custom);
        $grids = $custom['grids'];
        self::assertIsArray($grids);
        self::assertSame([
            'name' => 'nl',
            'countryId' => 'NL',
            'parent' => 'default',
            'blocks' => [
                'postcode' => ['alias' => 'postcode', 'sortOrder' => 15, 'colSpan' => 4, 'mdColSpan' => 2],
                'city' => ['alias' => 'city', 'sortOrder' => 5, 'colSpan' => 12, 'mdColSpan' => 6],
            ],
        ], $grids['nl']);
    }

    public function testRejectsAnUnknownParentGrid(): void
    {
        $xml = new DOMDocument();
        self::assertTrue($xml->loadXML(
            '<config><grid_layout name="custom"><grid name="nl" parent="missing"/></grid_layout></config>'
        ));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Grid uses parent "missing" which does not exist');
        $this->getConverter()->convert($xml);
    }

    private function getConverter(): Converter
    {
        $converter = $this->getObjectManager()->get(Converter::class);
        self::assertInstanceOf(Converter::class, $converter);

        return $converter;
    }
}
