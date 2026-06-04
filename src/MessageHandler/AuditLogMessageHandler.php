<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\AuditLogMessage;
use Doctrine\ORM\EntityManagerInterface;
use Gedmo\Loggable\Entity\LogEntry;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
readonly class AuditLogMessageHandler
{
    public function __construct(
        private EntityManagerInterface $auditEntityManager
    ) {}

    public function __invoke(AuditLogMessage $message): void
    {
        $auditEntry = new LogEntry();
        $auditEntry->setAction($message->getAction());
        $auditEntry->setLoggedAt($message->getLoggedAt());
        $auditEntry->setObjectId($message->getObjectId());
        $auditEntry->setObjectClass($message->getObjectClass());
        $auditEntry->setVersion($message->getVersion());
        $auditEntry->setData($message->getData());
        $auditEntry->setUsername($message->getUsername());

        $this->auditEntityManager->persist($auditEntry);
        $this->auditEntityManager->flush();
    }
}
