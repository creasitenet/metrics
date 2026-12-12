<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\HostSample;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<HostSample> */
final class HostSampleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, HostSample::class);
    }

    public function pruneBefore(\DateTimeImmutable $before): int
    {
        return (int) $this->createQueryBuilder('h')
            ->delete()
            ->andWhere('h.recordedAt < :before')
            ->setParameter('before', $before)
            ->getQuery()
            ->execute();
    }
}
