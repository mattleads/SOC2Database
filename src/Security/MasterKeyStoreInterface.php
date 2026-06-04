<?php

declare(strict_types=1);

namespace App\Security;

interface MasterKeyStoreInterface
{
    /**
     * Returns a specific master key by its ID.
     */
    public function getKeyById(int $id): string;

    /**
     * Returns the currently selected active master key data.
     * Use this for new encryptions.
     * Returns ['id' => int, 'key' => string]
     */
    public function getActiveKeyData(): array;

    /**
     * Rotates the oldest active master key (creates a new one).
     */
    public function rotateKey(): void;

    /**
     * Ensures the pool has exactly the required number of active keys.
     */
    public function initializePool(int $size = 10): void;
}
