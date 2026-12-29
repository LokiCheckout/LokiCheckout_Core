<?php declare(strict_types=1);

namespace LokiCheckout\Core\Controller\Index;

use Loki\Components\Exception\RedirectException;
use LokiCheckout\Core\Step\FinalStep;
use LokiCheckout\Core\Step\FinalStep\FinalizeToken;
use LokiCheckout\Core\Util\Checkout\AllowCheckoutAccess;
use LokiCheckout\Core\Validator\ValidatorInterface;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\Controller\Result\Forward as ForwardResult;
use Magento\Framework\Controller\Result\ForwardFactory as ForwardResultFactory;
use Magento\Framework\Controller\Result\Redirect as RedirectResult;
use Magento\Framework\Controller\Result\RedirectFactory as RedirectResultFactory;
use Magento\Framework\Data\Form\FormKey\Validator as FormKeyValidator;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface as MessageManager;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;

class Finalize implements HttpGetActionInterface, HttpPostActionInterface
{
    /**
     * @param ValidatorInterface[] $validators
     */
    public function __construct(
        private readonly Http $request,
        private readonly RedirectResultFactory $resultRedirectFactory,
        private readonly ForwardResultFactory $resultForwardFactory,
        private readonly FinalStep $finalStep,
        private readonly FinalizeToken $finalizeToken,
        private readonly AllowCheckoutAccess $allowCheckoutAccess,
        private readonly MessageManager $messageManager,
        private readonly PageFactory $pageFactory,
        private readonly FormKeyValidator $formKeyValidator,
        private readonly array $validators = [],
    ) {
    }

    /**
     * @return RedirectResult|ForwardResult|Page
     * @throws CouldNotSaveException
     */
    public function execute(): RedirectResult|ForwardResult|Page
    {
        if (false === $this->allowCheckoutAccess->allow()) {
            return $this->resultForwardFactory->create()->forward('noroute');
        }

        if (!$this->request->isPost()) {
            $token = $this->request->getParam(FinalizeToken::PARAM_NAME);
            if (!is_string($token) || !$this->finalizeToken->isValid($token)) {
                return $this->resultRedirectFactory->create()->setPath('checkout');
            }

            $page = $this->pageFactory->create();
            $page->setHeader('Cache-Control', 'no-store, private', true);
            $page->setHeader('Referrer-Policy', 'no-referrer', true);

            return $page;
        }

        $formKey = $this->request->getPostValue('form_key');
        if (!is_string($formKey)
            || $formKey !== $this->request->getParam('form_key')
            || !$this->formKeyValidator->validate($this->request)
        ) {
            $this->messageManager->addErrorMessage(__('Invalid Form Key. Please refresh the page.'));

            return $this->resultRedirectFactory->create()->setPath('checkout');
        }

        $token = $this->request->getPostValue(FinalizeToken::PARAM_NAME);
        if (!is_string($token) || !$this->finalizeToken->validate($token)) {
            $this->messageManager->addErrorMessage(__('Your session has expired. Please try again.'));

            return $this->resultRedirectFactory->create()->setPath('checkout');
        }

        if (false === $this->validate()) {
            return $this->resultRedirectFactory->create()->setPath('checkout');
        }

        $redirectUrl = '';

        try {
            $this->finalStep->submit();
        } catch (RedirectException $e) {
            $redirectUrl = $e->getUrl();
        }

        $result = $this->resultRedirectFactory->create();
        return $result->setUrl($redirectUrl);
    }

    private function validate(): bool
    {
        $errors = [];

        try {
            foreach ([$this->finalStep, ...$this->validators] as $validator) {
                $result = $validator->validate();
                if (is_array($result)) {
                    $errors = array_merge($errors, $result);
                }
            }
        } catch (LocalizedException $exception) {
            $errors[] = $exception->getMessage();
        }

        foreach ($errors as $error) {
            $this->messageManager->addErrorMessage(__((string)$error));
        }

        return $errors === [];
    }
}
