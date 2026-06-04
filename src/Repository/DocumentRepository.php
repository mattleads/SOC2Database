<?php

namespace App\Repository;

use App\Entity\Document;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class DocumentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Document::class);
    }

    public function findAccessibleByUser(User $user): array
    {
        return $this->createQueryBuilder('d')
            ->leftJoin('d.shares', 's')
            ->andWhere('d.owner = :user')
            ->orWhere('s.sharedWith = :user')
            ->setParameter('user', $user)
            ->getQuery()
            ->getResult();
    }
}
