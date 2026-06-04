<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\KeyStore\MasterKey;
use Doctrine\ORM\EntityManagerInterface;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class MasterKeyStore implements MasterKeyStoreInterface
{
    private string $rootKey;

    public function __construct(
        #[Autowire(service: 'doctrine.orm.keys_entity_manager')]
        private readonly EntityManagerInterface $keyEntityManager,
        #[Autowire(env: 'ROOT_KEY')]
        string $rootKey
    ) {
        $this->rootKey = hex2bin($rootKey);
    }

    public function getKeyById(int $id): string
    {
        $keyEntity = $this->keyEntityManager->find(MasterKey::class, $id);
        if (!$keyEntity) {
            throw new RuntimeException("Master Key with ID $id not found.");
        }

        return $this->decryptKey($keyEntity->getEncryptedKey());
    }

    public function getActiveKeyData(): array
    {
        $activeKeys = $this->getActiveKeyEntities();

        if (count($activeKeys) === 0) {
            $this->initializePool();
            $activeKeys = $this->getActiveKeyEntities();
        }

        // Selection algorithm: Pick one based on current millisecond
        $index = (int) (microtime(true) * 1000) % count($activeKeys);
        $selectedKey = $activeKeys[$index];

        return [
            'id' => $selectedKey->getId(),
            'key' => $this->decryptKey($selectedKey->getEncryptedKey())
        ];
    }

    public function rotateKey(): void
    {
        $now = new \DateTimeImmutable();

        // 1. Find the oldest active key to deactivate
        $oldest = $this->keyEntityManager->createQueryBuilder()
            ->select('k')
            ->from(MasterKey::class, 'k')
            ->where('k.deactivatedAt IS NULL')
            ->orderBy('k.activatedAt', 'ASC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        if ($oldest) {
            $oldest->setDeactivatedAt($now);
        }

        // 2. Generate new key
        $newRawKey = random_bytes(32);
        $encryptedKey = $this->encryptKey($newRawKey);

        $newKeyEntity = new MasterKey();
        $newKeyEntity->setEncryptedKey($encryptedKey);
        $newKeyEntity->setActivatedAt($now);

        $this->keyEntityManager->persist($newKeyEntity);
        $this->keyEntityManager->flush();
    }

    public function initializePool(int $size = 10): void
    {
        $currentActive = count($this->getActiveKeyEntities());

        if ($currentActive >= $size) {
            return;
        }

        $toCreate = $size - $currentActive;
        $now = new \DateTimeImmutable();

        for ($i = 0; $i < $toCreate; $i++) {
            $newRawKey = random_bytes(32);
            $encryptedKey = $this->encryptKey($newRawKey);

            $newKeyEntity = new MasterKey();
            $newKeyEntity->setEncryptedKey($encryptedKey);
            // Set in the past to ensure they are active immediately
            $newKeyEntity->setActivatedAt($now->modify("-$i second"));
            $this->keyEntityManager->persist($newKeyEntity);
        }

        $this->keyEntityManager->flush();
    }

    /**
     * @return MasterKey[]
     */
    private function getActiveKeyEntities(): array
    {
        $now = new \DateTimeImmutable();

        return $this->keyEntityManager->createQueryBuilder()
            ->select('k')
            ->from(MasterKey::class, 'k')
            ->where('k.activatedAt <= :now')
            ->andWhere('k.deactivatedAt IS NULL OR k.deactivatedAt > :now')
            ->setParameter('now', $now)
            ->orderBy('k.activatedAt', 'ASC') // Consistent ordering for index selection
            ->getQuery()
            ->getResult();
    }

    private function encryptKey(string $rawKey): string
    {
        $iv = random_bytes(openssl_cipher_iv_length('aes-256-gcm'));
        $cipherText = openssl_encrypt($rawKey, 'aes-256-gcm', $this->rootKey, OPENSSL_RAW_DATA, $iv, $tag);
        return base64_encode($iv . $tag . $cipherText);
    }

    private function decryptKey(string $encryptedPayload): string
    {
        $decoded = base64_decode($encryptedPayload);
        $ivLength = openssl_cipher_iv_length('aes-256-gcm');

        $iv = substr($decoded, 0, $ivLength);
        $tag = substr($decoded, $ivLength, 16);
        $cipherText = substr($decoded, $ivLength + 16);

        $plainText = openssl_decrypt($cipherText, 'aes-256-gcm', $this->rootKey, OPENSSL_RAW_DATA, $iv, $tag);

        if ($plainText === false) {
            throw new RuntimeException("Failed to decrypt Master Key. Invalid ROOT_KEY.");
        }

        return $plainText;
    }
}
