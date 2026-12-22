<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use Loki\Components\Factory\ViewModelFactory;
use LokiCheckout\Core\Component\Checkout\Other\Agreements\AgreementContent;
use Magento\CheckoutAgreements\Api\Data\AgreementInterface;
use Magento\Framework\Escaper;
use PHPUnit\Framework\TestCase;

final class AgreementContentTest extends TestCase
{
    use TestTrait;

    public function testAgreementTablesRetainEveryRowInOrder(): void
    {
        $this->forAll(Generators::choose(1, 25))->then(function (int $rowCount): void {
            $rows = '';
            $expectedCells = [];
            for ($row = 1; $row <= $rowCount; $row++) {
                $rows .= '<tr><td>Office ' . $row . '</td><td>Mailbox ' . $row . '</td></tr>';
                $expectedCells[] = 'Office ' . $row;
                $expectedCells[] = 'Mailbox ' . $row;
            }

            $agreement = $this->createStub(AgreementInterface::class);
            $agreement->method('getContent')->willReturn('<table><tbody>' . $rows . '</tbody></table>');
            $agreement->method('getIsHtml')->willReturn(true);
            $block = new class ($agreement) {
                public function __construct(private readonly AgreementInterface $agreement)
                {
                }

                public function getAgreement(): AgreementInterface
                {
                    return $this->agreement;
                }
            };
            $escaper = new Escaper();
            $css = static fn(string $classes, string $scope): string => $classes;
            $viewModelFactory = $this->createStub(ViewModelFactory::class);
            $viewModelFactory->method('get')->willReturn(new AgreementContent($escaper));
            ob_start();
            try {
                require dirname(__DIR__, 2) . '/view/frontend/templates/checkout/other/agreement/modal/content.phtml';
                $html = (string)ob_get_contents();
            } finally {
                ob_end_clean();
            }

            $document = new \DOMDocument();
            $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new \DOMXPath($document);
            $cells = $xpath->query('//table/tbody/tr/td');
            self::assertNotFalse($cells);
            $actualCells = [];
            foreach ($cells as $cell) {
                $actualCells[] = $cell->textContent;
            }

            self::assertSame($expectedCells, $actualCells);
        });
    }
}
