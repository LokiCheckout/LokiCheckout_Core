<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use LokiCheckout\Core\Util\Component\AddressStateProvider;
use LokiCheckout\Core\Validator\Component\PostcodeFormatValidator;
use LokiCheckout\Core\ViewModel\State\AddressStateInterface;
use Loki\Components\Component\ComponentInterface;
use Magento\Directory\Model\Country\Postcode\ConfigInterface;
use Magento\Framework\View\Element\AbstractBlock;
use PHPUnit\Framework\TestCase;

final class PostcodeFormatValidatorTest extends TestCase
{
    use TestTrait;

    public function testPostcodeMatchingThePatternPasses(): void
    {
        $this->forAll(Generators::choose(1000, 9999), Generators::elements(['AA', 'XZ', 'BC']))
            ->then(function (int $digits, string $letters): void {
                self::assertTrue($this->validate($digits . ' ' . $letters, 'NL'));
                self::assertTrue($this->validate($digits . $letters, 'NL'));
                self::assertIsArray($this->validate($letters . $digits, 'NL'));
                self::assertIsArray($this->validate($digits . $letters . 'A', 'NL'));
            });
    }

    public function testEmptyPostcodeOrUnknownCountryPasses(): void
    {
        $this->forAll(Generators::string(), Generators::elements([null, '', 'US', 'XX']))
            ->then(function (string $postcode, ?string $countryId): void {
                self::assertTrue($this->validate($postcode, $countryId));
                self::assertTrue($this->validate('', 'NL'));
            });
    }

    private function validate(string $postcode, ?string $countryId): bool|array
    {
        $config = $this->createStub(ConfigInterface::class);
        $config->method('getPostCodes')->willReturn([
            'NL' => ['pattern_1' => ['pattern' => '^[1-9][0-9]{3}\s?[a-zA-Z]{2}$', 'example' => '1234 AB']],
        ]);
        $addressState = $this->createStub(AddressStateInterface::class);
        $addressState->method('get')->willReturn($countryId);
        $provider = $this->createStub(AddressStateProvider::class);
        $provider->method('getAddressState')->willReturn($addressState);
        $component = $this->createStub(ComponentInterface::class);
        $component->method('getBlock')->willReturn($this->createStub(AbstractBlock::class));

        return (new PostcodeFormatValidator($config, $provider))->validate($postcode, $component);
    }
}
