<?php

declare(strict_types=1);

namespace App\Message;

readonly class AuditLogMessage
{
    public function __construct(
        private string             $action,
        private \DateTimeInterface $loggedAt,
        private ?string            $objectId,
        private string             $objectClass,
        private int                $version,
        private ?array             $data,
        private ?string            $username
    ) {}

    public function getAction(): string
    {
        return $this->action;
    }

    public function getLoggedAt(): \DateTimeInterface
    {
        return $this->loggedAt;
    }

    public function getObjectId(): ?string
    {
        return $this->objectId;
    }

    public function getObjectClass(): string
    {
        return $this->objectClass;
    }

    public function getVersion(): int
    {
        return $this->version;
    }

    public function getData(): ?array
    {
        return $this->data;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }
}
