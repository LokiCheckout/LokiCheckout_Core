<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Controller\Index;

use LokiCheckout\Core\Controller\Index\Finalize;
use LokiCheckout\Core\Step\FinalStep\FinalizeToken;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\App\Request\Http;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Forward;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Message\MessageInterface;
use Magento\Framework\View\Result\Page;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use PHPUnit\Framework\TestCase;

#[AppArea('frontend')]
class FinalizeTest extends TestCase
{
    #[ConfigFixture('loki_checkout/general/enable', 1, 'store', 'default')]
    public function testInvalidTokenRedirectsWithoutPlacingOrder(): void
    {
        $result = $this->executePost('invalid-token', $this->getFormKey());

        $this->assertInstanceOf(Redirect::class, $result);

        $messageManager = ObjectManager::getInstance()->get(ManagerInterface::class);
        $this->assertNotEmpty($messageManager->getMessages()->getItemsByType(MessageInterface::TYPE_ERROR));
    }

    #[ConfigFixture('loki_checkout/general/enable', 1, 'store', 'default')]
    public function testFormKeyDoesNotReplaceToken(): void
    {
        $result = $this->executePost('', $this->getFormKey());

        $this->assertInstanceOf(Redirect::class, $result);

        $messageManager = ObjectManager::getInstance()->get(ManagerInterface::class);
        $this->assertNotEmpty($messageManager->getMessages()->getItemsByType(MessageInterface::TYPE_ERROR));
    }

    #[ConfigFixture('loki_checkout/general/enable', 1, 'store', 'default')]
    public function testMissingFormKeyDoesNotConsumeToken(): void
    {
        $this->assertFormKeyRejectionDoesNotConsumeToken(null);
    }

    #[ConfigFixture('loki_checkout/general/enable', 1, 'store', 'default')]
    public function testInvalidFormKeyDoesNotConsumeToken(): void
    {
        $this->assertFormKeyRejectionDoesNotConsumeToken('invalid');
    }

    #[ConfigFixture('loki_checkout/general/enable', 1, 'store', 'default')]
    public function testExpiredTokenIsRejectedWithValidFormKey(): void
    {
        $objectManager = ObjectManager::getInstance();
        $token = $objectManager->get(FinalizeToken::class)->getToken();
        $session = $objectManager->get(\Magento\Checkout\Model\Session::class);
        $session->setData('loki_checkout_finalize_token_created_at', time() - 3601);

        $this->assertInstanceOf(Redirect::class, $this->executePost($token, $this->getFormKey()));

        $messages = $objectManager->get(ManagerInterface::class)->getMessages();
        $this->assertNotEmpty($messages->getItemsByType(MessageInterface::TYPE_ERROR));
    }

    #[ConfigFixture('loki_checkout/general/enable', 0, 'store', 'default')]
    public function testDisabledCheckoutIsNotReachable(): void
    {
        $token = ObjectManager::getInstance()->get(FinalizeToken::class)->getToken();

        $this->assertInstanceOf(Forward::class, $this->executePost($token, $this->getFormKey()));
    }

    private function assertFormKeyRejectionDoesNotConsumeToken(?string $formKey): void
    {
        $finalizeToken = ObjectManager::getInstance()->get(FinalizeToken::class);
        $token = $finalizeToken->getToken();
        $this->assertInstanceOf(Redirect::class, $this->executePost($token, $formKey));
        $this->assertTrue($finalizeToken->isValid($token));
    }

    private function getFormKey(): string
    {
        return ObjectManager::getInstance()->get(FormKey::class)->getFormKey();
    }

    private function executePost(string $token, ?string $formKey): Redirect|Forward|Page
    {
        $objectManager = ObjectManager::getInstance();
        /** @var Http $request */
        $request = $objectManager->create(RequestInterface::class);
        $request->setMethod('POST');
        $data = [FinalizeToken::PARAM_NAME => $token];

        if ($formKey !== null) {
            $data['form_key'] = $formKey;
        }

        $request->setPostValue($data);
        $subject = $objectManager->create(Finalize::class, ['request' => $request]);

        return $subject->execute();
    }
}
