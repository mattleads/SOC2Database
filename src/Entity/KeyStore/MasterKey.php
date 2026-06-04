<?php

declare(strict_types=1);

namespace App\Entity\KeyStore;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'master_keys')]
class MasterKey
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    // The key itself (encrypted with ROOT_KEY)
    #[ORM\Column(type: 'text')]
    private ?string $encryptedKey = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $activatedAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $deactivatedAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEncryptedKey(): ?string
    {
        return $this->encryptedKey;
    }

    public function setEncryptedKey(string $encryptedKey): static
    {
        $this->encryptedKey = $encryptedKey;
        return $this;
    }

    public function getActivatedAt(): ?\DateTimeImmutable
    {
        return $this->activatedAt;
    }

    public function setActivatedAt(\DateTimeImmutable $activatedAt): static
    {
        $this->activatedAt = $activatedAt;
        return $this;
    }

    public function getDeactivatedAt(): ?\DateTimeImmutable
    {
        return $this->deactivatedAt;
    }

    public function setDeactivatedAt(?\DateTimeImmutable $deactivatedAt): static
    {
        $this->deactivatedAt = $deactivatedAt;
        return $this;
    }

    public function isActive(\DateTimeImmutable $at = null): bool
    {
        $at = $at ?? new \DateTimeImmutable();

        if ($this->activatedAt > $at) {
            return false;
        }

        if ($this->deactivatedAt !== null && $this->deactivatedAt < $at) {
            return false;
        }

        return true;
    }
}
