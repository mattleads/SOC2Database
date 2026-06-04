<?php

declare(strict_types=1);

namespace App\Security;

readonly class EnvelopeCryptoService implements EnvelopeCryptoServiceInterface
{
    public function __construct(
        private MasterKeyStoreInterface $masterKeyStore
    ) {}

    /**
     * Generates a new 256-bit symmetric DEK for a document.
     */
    public function generateDek(): string
    {
        return random_bytes(32);
    }

    /**
     * Encrypts the raw document text using the DEK (AES-256-GCM).
     */
    public function encryptContent(string $plainText, string $dek): string
    {
        $iv = random_bytes(openssl_cipher_iv_length('aes-256-gcm'));
        $cipherText = openssl_encrypt($plainText, 'aes-256-gcm', $dek, OPENSSL_RAW_DATA, $iv, $tag);

        // Return a combined, base64-encoded string
        return base64_encode($iv . $tag . $cipherText);
    }

    /**
     * Decrypts the raw document text using the DEK.
     */
    public function decryptContent(string $encryptedPayload, string $dek): ?string
    {
        $decoded = base64_decode($encryptedPayload);
        $ivLength = openssl_cipher_iv_length('aes-256-gcm');

        $iv = substr($decoded, 0, $ivLength);
        $tag = substr($decoded, $ivLength, 16);
        $cipherText = substr($decoded, $ivLength + 16);

        $plainText = openssl_decrypt($cipherText, 'aes-256-gcm', $dek, OPENSSL_RAW_DATA, $iv, $tag);

        return $plainText !== false ? $plainText : null;
    }

    /**
     * Encrypts the DEK using the Server Master Key (Symmetric).
     * Returns a string with format: "keyId:encryptedPayload"
     */
    public function encryptDekForServer(string $dek): string
    {
        $activeKeyData = $this->masterKeyStore->getActiveKeyData();
        $keyId = $activeKeyData['id'];
        $masterKey = $activeKeyData['key'];

        $encrypted = $this->encryptContent($dek, $masterKey);

        return $keyId . ':' . $encrypted;
    }

    /**
     * Decrypts the Server's copy of the DEK.
     * Expects input format: "keyId:encryptedPayload"
     */
    public function decryptDekFromServer(string $serverEncryptedDek): ?string
    {
        if (!str_contains($serverEncryptedDek, ':')) {
            return null;
        }

        [$keyId, $encryptedPayload] = explode(':', $serverEncryptedDek, 2);

        $masterKey = $this->masterKeyStore->getKeyById((int) $keyId);

        return $this->decryptContent($encryptedPayload, $masterKey);
    }

    /**
     * Encrypts the DEK using a User's RSA Public Key (Asymmetric).
     */
    public function encryptDekForUser(string $dek, string $userPublicKey): string
    {
        $success = openssl_public_encrypt($dek, $encryptedDek, $userPublicKey, OPENSSL_PKCS1_OAEP_PADDING);

        if (!$success) {
            throw new \RuntimeException('Failed to encrypt DEK with User Public Key.');
        }

        return base64_encode($encryptedDek);
    }

    /**
     * Decrypts the DEK using a User's RSA Private Key.
     */
    public function decryptDekWithUserKey(string $base64EncryptedDek, string $userPrivateKey): string
    {
        $encryptedDek = base64_decode($base64EncryptedDek);
        $success = openssl_private_decrypt($encryptedDek, $decryptedDek, $userPrivateKey, OPENSSL_PKCS1_OAEP_PADDING);

        if (!$success) {
            throw new \RuntimeException('Failed to decrypt DEK. Invalid Private Key.');
        }

        return $decryptedDek;
    }
}
