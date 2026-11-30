<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\ViewModel\OptionModel;

use Loki\Components\Component\ComponentViewModelInterface;
use LokiCheckout\Core\ViewModel\OptionModel\NoYesOptionModel;
use PHPUnit\Framework\TestCase;

final class NoYesOptionModelTest extends TestCase
{
    public function testOrdersNoBeforeYesWithoutChangingTheirValues(): void
    {
        self::assertSame(
            [0 => 'No', 1 => 'Yes'],
            (new NoYesOptionModel())->getOptions($this->createMock(ComponentViewModelInterface::class))
        );
    }
}
