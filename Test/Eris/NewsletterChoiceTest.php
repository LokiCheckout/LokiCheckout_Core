<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use LokiCheckout\Core\Test\Unit\Stub\CheckoutSessionDataStub;
use LokiCheckout\Core\Util\NewsletterChoice;
use PHPUnit\Framework\TestCase;

final class NewsletterChoiceTest extends TestCase
{
    use TestTrait;

    public function testChoiceIgnoresCaseAndSurroundingSpaces(): void
    {
        $this->forAll($this->email(), Generators::bool(), Generators::elements(['', ' ', "\n", "\t "]))
            ->then(function (string $email, bool $choice, string $padding): void {
                $newsletterChoice = new NewsletterChoice(CheckoutSessionDataStub::create());
                $newsletterChoice->setChoice($padding . strtoupper($email) . $padding, $choice);
                $newsletterChoice->addSubscribedEmail($padding . strtoupper($email));

                self::assertSame($choice, $newsletterChoice->getChoice($email));
                self::assertNull($newsletterChoice->getChoice('x' . $email));
                self::assertTrue($newsletterChoice->hasSubscribedEmail($email . $padding));
                self::assertFalse($newsletterChoice->hasSubscribedEmail('x' . $email));
            });
    }

    public function testSubscribedEmailsBehaveAsASet(): void
    {
        $operations = Generators::seq(Generators::tuple(Generators::bool(), $this->email()));
        $this->forAll($operations)->then(function (array $operations): void {
            $newsletterChoice = new NewsletterChoice(CheckoutSessionDataStub::create());
            $expected = [];
            foreach ($operations as [$add, $email]) {
                if ($add) {
                    $newsletterChoice->addSubscribedEmail($email);
                    $expected[strtolower($email)] = true;
                } else {
                    $newsletterChoice->removeSubscribedEmail($email);
                    unset($expected[strtolower($email)]);
                }
            }

            foreach (['jane@example.com', 'john@example.com', 'a@example.org'] as $email) {
                self::assertSame(isset($expected[$email]), $newsletterChoice->hasSubscribedEmail($email));
            }

            $newsletterChoice->reset();
            self::assertFalse($newsletterChoice->hasSubscribedEmail('jane@example.com'));
        });
    }

    private function email()
    {
        return Generators::elements(['jane@example.com', 'Jane@Example.com', 'john@example.com', 'a@example.org']);
    }
}
