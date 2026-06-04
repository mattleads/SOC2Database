<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\DocumentRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;

#[ORM\Entity(repositoryClass: DocumentRepository::class)]
#[ORM\Table(name: 'documents')]
#[Gedmo\Loggable]
class Document
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $owner = null;

    #[ORM\Column(type: 'string', length: 255)]
    #[Gedmo\Versioned]
    private ?string $title = null;

    // The AES-256-GCM Encrypted Content
    #[ORM\Column(type: 'text')]
    private ?string $encryptedContent = null;

    // The DEK encrypted with the Server's Master Key
    #[ORM\Column(type: 'string', length: 255)]
    private ?string $serverEncryptedDek = null;

    #[ORM\OneToMany(targetEntity: DocumentShare::class, mappedBy: 'document', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $shares;

    public function __construct()
    {
        $this->shares = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOwner(): ?User
    {
        return $this->owner;
    }

    public function setOwner(?User $owner): static
    {
        $this->owner = $owner;
        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): static
    {
        $this->title = $title;
        return $this;
    }

    public function getEncryptedContent(): ?string
    {
        return $this->encryptedContent;
    }

    public function setEncryptedContent(string $encryptedContent): static
    {
        $this->encryptedContent = $encryptedContent;
        return $this;
    }

    public function getServerEncryptedDek(): ?string
    {
        return $this->serverEncryptedDek;
    }

    public function setServerEncryptedDek(string $serverEncryptedDek): static
    {
        $this->serverEncryptedDek = $serverEncryptedDek;
        return $this;
    }

    public function getShares(): Collection
    {
        return $this->shares;
    }

    public function addShare(DocumentShare $share): static
    {
        if (!$this->shares->contains($share)) {
            $this->shares->add($share);
            $share->setDocument($this);
        }
        return $this;
    }

    public function removeShare(DocumentShare $share): static
    {
        if ($this->shares->removeElement($share)) {
            // set the owning side to null (unless already changed)
            if ($share->getDocument() === $this) {
                $share->setDocument(null);
            }
        }
        return $this;
    }
}
