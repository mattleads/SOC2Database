<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Document;
use App\Entity\DocumentShare;
use App\Entity\User;
use App\Security\EnvelopeCryptoServiceInterface;
use Doctrine\ORM\EntityManagerInterface;

readonly class DocumentManager implements DocumentManagerInterface
{
    public function __construct(
        private EnvelopeCryptoServiceInterface $crypto,
        private EntityManagerInterface         $em
    ) {}

    /**
     * {@inheritdoc}
     */
    public function createDocument(User $owner, string $title, string $plainTextContent): Document
    {
        // 1. Generate the unique DEK
        $dek = $this->crypto->generateDek();

        // 2. Encrypt the content
        $encryptedContent = $this->crypto->encryptContent($plainTextContent, $dek);

        // 3. Encrypt the DEK for the server
        $serverDek = $this->crypto->encryptDekForServer($dek);

        // 4. Build the entity
        $document = new Document();
        $document->setOwner($owner);
        $document->setTitle($title);
        $document->setEncryptedContent($encryptedContent);
        $document->setServerEncryptedDek($serverDek);

        // 5. Automatically share it with the owner so they can read it!
        $this->shareDocumentWithUser($document, $owner, $dek, DocumentShare::LEVEL_EDIT);

        $this->em->persist($document);

        return $document;
    }

    /**
     * {@inheritdoc}
     */
    public function shareDocument(Document $document, User $targetUser, string $accessLevel): void
    {
        // For security/automation, the server uses its master key to retrieve the DEK to share it
        $dek = $this->crypto->decryptDekFromServer($document->getServerEncryptedDek());

        $this->shareDocumentWithUser($document, $targetUser, $dek, $accessLevel);
    }

    private function shareDocumentWithUser(Document $document, User $user, string $dek, string $accessLevel): void
    {
        // Wrap the DEK in the target user's Public Key
        $userEncryptedDek = $this->crypto->encryptDekForUser($dek, $user->getPublicKey());

        $share = new DocumentShare();
        $share->setDocument($document);
        $share->setSharedWith($user);
        $share->setAccessLevel($accessLevel);
        $share->setUserEncryptedDek($userEncryptedDek);

        $document->addShare($share);
        $this->em->persist($share);
    }

    /**
     * {@inheritdoc}
     */
    public function readDocumentContent(Document $document, User $user, string $userPrivateKey): string
    {
        // 1. Find the user's envelope (Share record)
        $share = null;
        foreach ($document->getShares() as $s) {
            if ($s->getSharedWith() === $user) {
                $share = $s;
                break;
            }
        }

        if (!$share) {
            throw new \Exception("User does not have access to this document.");
        }

        // 2. Open the envelope using their private key to get the DEK
        $dek = $this->crypto->decryptDekWithUserKey($share->getUserEncryptedDek(), $userPrivateKey);

        // 3. Decrypt the content
        return $this->crypto->decryptContent($document->getEncryptedContent(), $dek);
    }
}
