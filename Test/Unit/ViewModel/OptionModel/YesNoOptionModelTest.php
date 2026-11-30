<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\ViewModel\OptionModel;

use Loki\Components\Component\ComponentViewModelInterface;
use LokiCheckout\Core\ViewModel\OptionModel\YesNoOptionModel;
use PHPUnit\Framework\TestCase;

final class YesNoOptionModelTest extends TestCase
{
    public function testOrdersYesBeforeNoWithoutChangingTheirValues(): void
    {
        self::assertSame(
            [1 => 'Yes', 0 => 'No'],
            (new YesNoOptionModel())->getOptions($this->createMock(ComponentViewModelInterface::class))
        );
    }
}
