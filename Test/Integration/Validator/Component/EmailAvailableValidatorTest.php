<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Validator\Component;

use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterfaceFactory;
use Magento\Customer\Model\AccountManagement;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Phrase;
use Magento\Framework\Phrase\RendererInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use PHPUnit\Framework\TestCase;
use LokiCheckout\Core\Validator\Component\EmailAvailableValidator;

#[AppArea('frontend')]
class EmailAvailableValidatorTest extends TestCase
{
    public function testWithNoValue(): void
    {
        $validator = ObjectManager::getInstance()->get(EmailAvailableValidator::class);
        $this->assertTrue($validator->validate(null));
    }

    public function testInvalidEmailMessageIsTranslated(): void
    {
        $originalRenderer = Phrase::getRenderer();
        Phrase::setRenderer(new class implements RendererInterface {
            public function render(array $source, array $arguments)
            {
                return '[translated] ' . end($source);
            }
        });

        try {
            $validator = ObjectManager::getInstance()->get(EmailAvailableValidator::class);
            $this->assertSame(['[translated] Invalid email address'], $validator->validate('john'));
        } finally {
            Phrase::setRenderer($originalRenderer);
        }
    }

    #[ConfigFixture(AccountManagement::GUEST_CHECKOUT_LOGIN_OPTION_SYS_CONFIG, 1, 'website')]
    #[ConfigFixture(AccountManagement::GUEST_CHECKOUT_LOGIN_OPTION_SYS_CONFIG, 1, 'store', 'default')]
    public function testWithExistingEmail(): void
    {
        $this->createCustomer('john@example.com');

        $validator = ObjectManager::getInstance()->get(EmailAvailableValidator::class);
        $email = 'john@example.com';
        $result = $validator->validate($email);

        $this->assertNotTrue($result);
        $this->assertIsArray($result);
        $this->assertTrue(count($result) === 1);
        $this->assertStringContainsString('is not available', $result[0]);
    }

    #[ConfigFixture(AccountManagement::GUEST_CHECKOUT_LOGIN_OPTION_SYS_CONFIG, 0, 'website')]
    #[ConfigFixture(AccountManagement::GUEST_CHECKOUT_LOGIN_OPTION_SYS_CONFIG, 0, 'store', 'default')]
    public function testExistingEmailIsNotDisclosedWhenGuestCheckoutLoginIsDisabled(): void
    {
        $this->createCustomer('john@example.com');

        $validator = ObjectManager::getInstance()->get(EmailAvailableValidator::class);
        $this->assertTrue($validator->validate('john@example.com'));
    }

    private function createCustomer(string $email)
    {
        $customerRepository = ObjectManager::getInstance()->get(CustomerRepositoryInterface::class);
        try {
            $customerRepository->get($email);
            return;
        } catch (NoSuchEntityException $e) {
        } catch (LocalizedException $e) {
        }

        $customerFactory = ObjectManager::getInstance()->get(CustomerInterfaceFactory::class);
        $customer = $customerFactory->create();
        $customer->setFirstname('John');
        $customer->setLastname('Doe');
        $customer->setEmail($email);
        $customerRepository->save($customer);
    }
}
