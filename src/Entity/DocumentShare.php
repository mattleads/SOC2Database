<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\DocumentShareRepository;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;

#[ORM\Entity(repositoryClass: DocumentShareRepository::class)]
#[ORM\Table(name: 'document_shares')]
#[ORM\UniqueConstraint(name: 'unique_document_user_share', columns: ['document_id', 'shared_with_id'])]
#[Gedmo\Loggable]
class DocumentShare
{
    public const string LEVEL_READ = 'READ';
    public const string LEVEL_EDIT = 'EDIT';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Document::class, inversedBy: 'shares')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Document $document = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $sharedWith = null;

    #[ORM\Column(type: 'string', length: 10)]
    #[Gedmo\Versioned]
    private ?string $accessLevel = self::LEVEL_READ;

    // The DEK encrypted specifically for $sharedWith's RSA Public Key
    #[ORM\Column(type: 'text')]
    private ?string $userEncryptedDek = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDocument(): ?Document
    {
        return $this->document;
    }

    public function setDocument(?Document $document): static
    {
        $this->document = $document;
        return $this;
    }

    public function getSharedWith(): ?User
    {
        return $this->sharedWith;
    }

    public function setSharedWith(?User $sharedWith): static
    {
        $this->sharedWith = $sharedWith;
        return $this;
    }

    public function getAccessLevel(): ?string
    {
        return $this->accessLevel;
    }

    public function setAccessLevel(string $accessLevel): static
    {
        $this->accessLevel = $accessLevel;
        return $this;
    }

    public function getUserEncryptedDek(): ?string
    {
        return $this->userEncryptedDek;
    }

    public function setUserEncryptedDek(string $userEncryptedDek): static
    {
        $this->userEncryptedDek = $userEncryptedDek;
        return $this;
    }
}
