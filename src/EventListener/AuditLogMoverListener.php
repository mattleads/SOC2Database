<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Message\AuditLogMessage;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Events;
use Gedmo\Loggable\Entity\LogEntry;
use SplObjectStorage;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsDoctrineListener(event: Events::onFlush, priority: 0, connection: 'default')]
#[AsDoctrineListener(event: Events::postFlush, priority: 0, connection: 'default')]
class AuditLogMoverListener
{
    private SplObjectStorage $logsToMove;

    public function __construct(
        private readonly MessageBusInterface $messageBus
    ) {
        $this->logsToMove = new SplObjectStorage();
    }

    public function onFlush(OnFlushEventArgs $args): void
    {
        $uow = $args->getObjectManager()->getUnitOfWork();

        foreach ($uow->getScheduledEntityInsertions() as $entity) {
            if ($entity instanceof LogEntry) {
                $this->logsToMove->attach($entity);
            }
        }
    }

    public function postFlush(PostFlushEventArgs $args): void
    {
        if (count($this->logsToMove) === 0) {
            return;
        }

        $em = $args->getObjectManager();

        foreach ($this->logsToMove as $log) {
            /** @var LogEntry $log */

            // Dispatch to Messenger
            $this->messageBus->dispatch(new AuditLogMessage(
                $log->getAction(),
                $log->getLoggedAt(),
                $log->getObjectId(),
                $log->getObjectClass(),
                $log->getVersion(),
                $log->getData(),
                $log->getUsername()
            ));

            // Remove the original from the primary database
            $em->remove($log);
        }

        $this->logsToMove = new SplObjectStorage();

        // Commit the removals in the primary DB
        $em->flush();
    }
}
