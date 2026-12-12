<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ContainerSample;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<ContainerSample> */
final class ContainerSampleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ContainerSample::class);
    }

    public function pruneBefore(\DateTimeImmutable $before): int
    {
        return (int) $this->createQueryBuilder('s')
            ->delete()
            ->andWhere('s.recordedAt < :before')
            ->setParameter('before', $before)
            ->getQuery()
            ->execute();
    }

    /**
     * @param list<string> $keepContainerIds
     */
    public function deleteOrphanedByContainerIds(array $keepContainerIds): int
    {
        $qb = $this->createQueryBuilder('s')->delete();

        if ([] !== $keepContainerIds) {
            $qb->andWhere('s.containerId NOT IN (:ids)')
                ->setParameter('ids', $keepContainerIds);
        }

        return (int) $qb->getQuery()->execute();
    }
}
