<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Document;
use App\Entity\User;

interface DocumentManagerInterface
{
    /**
     * Creates a new document and sets up the initial cryptography.
     * Note: This does NOT flush the EntityManager.
     */
    public function createDocument(User $owner, string $title, string $plainTextContent): Document;

    /**
     * Shares an existing document with a new user.
     * Note: This does NOT flush the EntityManager.
     */
    public function shareDocument(Document $document, User $targetUser, string $accessLevel): void;

    /**
     * Reads a document on behalf of a user.
     */
    public function readDocumentContent(Document $document, User $user, string $userPrivateKey): string;
}
