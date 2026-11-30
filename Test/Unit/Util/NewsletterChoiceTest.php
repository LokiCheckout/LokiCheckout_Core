<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Unit\Util;

use LokiCheckout\Core\Test\Unit\Stub\CheckoutSessionDataStub;
use LokiCheckout\Core\Util\NewsletterChoice;
use PHPUnit\Framework\TestCase;

final class NewsletterChoiceTest extends TestCase
{
    public function testGetChoiceReturnsNullWithoutChoice(): void
    {
        $newsletterChoice = new NewsletterChoice(CheckoutSessionDataStub::create());

        $this->assertNull($newsletterChoice->getChoice('jane@example.com'));
    }

    public function testSetChoiceIsReturnedByGetChoice(): void
    {
        $newsletterChoice = new NewsletterChoice(CheckoutSessionDataStub::create());

        $newsletterChoice->setChoice('jane@example.com', true);
        $newsletterChoice->setChoice('john@example.com', false);

        $this->assertTrue($newsletterChoice->getChoice('jane@example.com'));
        $this->assertFalse($newsletterChoice->getChoice('john@example.com'));
    }

    public function testChoiceIsStoredPerNormalizedEmail(): void
    {
        $session = CheckoutSessionDataStub::create();
        $newsletterChoice = new NewsletterChoice($session);

        $newsletterChoice->setChoice('  Jane@Example.COM ', true);

        $this->assertTrue($newsletterChoice->getChoice('jane@example.com'));
        $this->assertTrue($newsletterChoice->getChoice("JANE@example.com\n"));
        $this->assertSame(
            ['jane@example.com' => true],
            $session->getData(NewsletterChoice::CHOICE_SESSION_KEY)
        );
    }

    public function testSetChoiceOverwritesPreviousChoice(): void
    {
        $newsletterChoice = new NewsletterChoice(CheckoutSessionDataStub::create());

        $newsletterChoice->setChoice('jane@example.com', true);
        $newsletterChoice->setChoice('jane@example.com', false);

        $this->assertFalse($newsletterChoice->getChoice('jane@example.com'));
    }

    public function testSetChoiceIgnoresEmptyEmail(): void
    {
        $session = CheckoutSessionDataStub::create();
        $newsletterChoice = new NewsletterChoice($session);

        $newsletterChoice->setChoice('   ', true);

        $this->assertNull($session->getData(NewsletterChoice::CHOICE_SESSION_KEY));
        $this->assertNull($newsletterChoice->getChoice(''));
    }

    public function testInvalidSessionDataIsIgnored(): void
    {
        $session = CheckoutSessionDataStub::create();
        $session->setData(NewsletterChoice::CHOICE_SESSION_KEY, 'invalid');
        $session->setData(NewsletterChoice::SUBSCRIBED_EMAILS_SESSION_KEY, 'invalid');
        $newsletterChoice = new NewsletterChoice($session);

        $this->assertNull($newsletterChoice->getChoice('jane@example.com'));
        $this->assertFalse($newsletterChoice->hasSubscribedEmail('jane@example.com'));
    }

    public function testHasSubscribedEmailReturnsFalseWithoutEmails(): void
    {
        $newsletterChoice = new NewsletterChoice(CheckoutSessionDataStub::create());

        $this->assertFalse($newsletterChoice->hasSubscribedEmail('jane@example.com'));
    }

    public function testAddSubscribedEmailIsNormalizedAndUnique(): void
    {
        $session = CheckoutSessionDataStub::create();
        $newsletterChoice = new NewsletterChoice($session);

        $newsletterChoice->addSubscribedEmail(' Jane@Example.com ');
        $newsletterChoice->addSubscribedEmail('jane@example.com');
        $newsletterChoice->addSubscribedEmail('john@example.com');

        $this->assertTrue($newsletterChoice->hasSubscribedEmail('JANE@example.com'));
        $this->assertTrue($newsletterChoice->hasSubscribedEmail('john@example.com'));
        $this->assertFalse($newsletterChoice->hasSubscribedEmail('other@example.com'));
        $this->assertSame(
            ['jane@example.com', 'john@example.com'],
            $session->getData(NewsletterChoice::SUBSCRIBED_EMAILS_SESSION_KEY)
        );
    }

    public function testAddSubscribedEmailIgnoresEmptyEmail(): void
    {
        $session = CheckoutSessionDataStub::create();
        $newsletterChoice = new NewsletterChoice($session);

        $newsletterChoice->addSubscribedEmail('');
        $newsletterChoice->addSubscribedEmail("  \t");

        $this->assertFalse($newsletterChoice->hasSubscribedEmail(''));
        $this->assertNull($session->getData(NewsletterChoice::SUBSCRIBED_EMAILS_SESSION_KEY));
    }

    public function testRemoveSubscribedEmail(): void
    {
        $session = CheckoutSessionDataStub::create();
        $newsletterChoice = new NewsletterChoice($session);
        $newsletterChoice->addSubscribedEmail('jane@example.com');
        $newsletterChoice->addSubscribedEmail('john@example.com');

        $newsletterChoice->removeSubscribedEmail(' JANE@example.com');

        $this->assertFalse($newsletterChoice->hasSubscribedEmail('jane@example.com'));
        $this->assertTrue($newsletterChoice->hasSubscribedEmail('john@example.com'));
        $this->assertSame(
            ['john@example.com'],
            $session->getData(NewsletterChoice::SUBSCRIBED_EMAILS_SESSION_KEY)
        );
    }

    public function testRemoveUnknownSubscribedEmailKeepsOthers(): void
    {
        $newsletterChoice = new NewsletterChoice(CheckoutSessionDataStub::create());
        $newsletterChoice->addSubscribedEmail('jane@example.com');

        $newsletterChoice->removeSubscribedEmail('other@example.com');

        $this->assertTrue($newsletterChoice->hasSubscribedEmail('jane@example.com'));
    }

    public function testReset(): void
    {
        $session = CheckoutSessionDataStub::create();
        $newsletterChoice = new NewsletterChoice($session);
        $newsletterChoice->setChoice('jane@example.com', true);
        $newsletterChoice->addSubscribedEmail('jane@example.com');

        $newsletterChoice->reset();

        $this->assertNull($newsletterChoice->getChoice('jane@example.com'));
        $this->assertFalse($newsletterChoice->hasSubscribedEmail('jane@example.com'));
        $this->assertNull($session->getData(NewsletterChoice::CHOICE_SESSION_KEY));
        $this->assertNull($session->getData(NewsletterChoice::SUBSCRIBED_EMAILS_SESSION_KEY));
    }
}
