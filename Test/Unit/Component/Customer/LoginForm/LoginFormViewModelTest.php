<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Component\Customer\LoginForm;

use LokiCheckout\Core\Component\Customer\LoginForm\LoginFormViewModel;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

final class LoginFormViewModelTest extends TestCase
{
    public function testLoginFormNeverBlocksTheValidationOfAStep(): void
    {
        $skipValidation = new ReflectionProperty(LoginFormViewModel::class, 'skipValidation');

        $this->assertTrue($skipValidation->getValue(new LoginFormViewModel()));
    }
}
