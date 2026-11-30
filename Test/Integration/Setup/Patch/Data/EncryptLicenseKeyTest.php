<?php declare(strict_types=1);

namespace LokiCheckout\Core\Test\Integration\Setup\Patch\Data;

use LokiCheckout\Core\Setup\Patch\Data\EncryptLicenseKey;
use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;

#[AppArea('frontend')]
#[DbIsolation(true)]
final class EncryptLicenseKeyTest extends LokiCheckoutTestCase
{
    public function testPatchEncryptsOnlyPlaintextLicenseValuesAndIsIdempotent(): void
    {
        $objectManager = $this->getObjectManager();
        $resource = $objectManager->get(ResourceConnection::class);
        self::assertInstanceOf(ResourceConnection::class, $resource);
        $connection = $resource->getConnection();
        $table = $resource->getTableName('core_config_data');
        $encryptor = $objectManager->get(EncryptorInterface::class);
        self::assertInstanceOf(EncryptorInterface::class, $encryptor);
        $path = 'loki_checkout/general/license_key';
        $existingCiphertext = $encryptor->encrypt('already-encrypted');
        $connection->insertOnDuplicate($table, [
            ['scope' => 'default', 'scope_id' => 0, 'path' => $path, 'value' => 'plain-test-key'],
            ['scope' => 'websites', 'scope_id' => 0, 'path' => $path, 'value' => $existingCiphertext],
            ['scope' => 'stores', 'scope_id' => 0, 'path' => $path, 'value' => ''],
        ], ['value']);
        $select = $connection->select()->from($table, ['scope', 'value'])->where('path = ?', $path);

        $patch = $objectManager->get(EncryptLicenseKey::class);
        self::assertInstanceOf(EncryptLicenseKey::class, $patch);
        $patch->apply();
        $values = $connection->fetchPairs($select);
        $ciphertext = $values['default'];

        self::assertIsString($ciphertext);
        self::assertNotSame('plain-test-key', $ciphertext);
        self::assertSame('plain-test-key', $encryptor->decrypt($ciphertext));
        self::assertSame($existingCiphertext, $values['websites']);
        self::assertSame('', $values['stores']);
        $patch->apply();
        self::assertSame($values, $connection->fetchPairs($select));
    }
}
