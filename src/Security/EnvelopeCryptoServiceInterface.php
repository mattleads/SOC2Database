<?php

declare(strict_types=1);

namespace App\Security;

interface EnvelopeCryptoServiceInterface
{
    /**
     * Generates a new 256-bit symmetric DEK for a document.
     */
    public function generateDek(): string;

    /**
     * Encrypts the raw document text using the DEK (AES-256-GCM).
     */
    public function encryptContent(string $plainText, string $dek): string;

    /**
     * Decrypts the raw document text using the DEK.
     */
    public function decryptContent(string $encryptedPayload, string $dek): ?string;

    /**
     * Encrypts the DEK using the Server Master Key (Symmetric).
     */
    public function encryptDekForServer(string $dek): string;

    /**
     * Decrypts the Server's copy of the DEK.
     */
    public function decryptDekFromServer(string $serverEncryptedDek): ?string;

    /**
     * Encrypts the DEK using a User's RSA Public Key (Asymmetric).
     */
    public function encryptDekForUser(string $dek, string $userPublicKey): string;

    /**
     * Decrypts the DEK using a User's RSA Private Key.
     */
    public function decryptDekWithUserKey(string $base64EncryptedDek, string $userPrivateKey): string;
}
