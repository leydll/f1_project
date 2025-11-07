<?php

namespace App\Repository;

use App\Entity\Infraction;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Infraction>
 */
class InfractionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Infraction::class);
    }

    /**
     * @param array<string, mixed> $criteria
     * @return list<Infraction>
     */
    public function searchWithFilters(array $criteria): array
    {
        $qb = $this->createQueryBuilder('i')
            ->innerJoin('i.team', 't')
            ->addSelect('t')
            ->leftJoin('i.driver', 'd')
            ->addSelect('d')
            ->orderBy('i.issuedAt', 'DESC');

        if (isset($criteria['team']) && null !== $criteria['team']) {
            $qb->andWhere('t.id = :teamId')->setParameter('teamId', (int) $criteria['team']);
        }

        if (isset($criteria['driver']) && null !== $criteria['driver']) {
            $qb->andWhere('d.id = :driverId')->setParameter('driverId', (int) $criteria['driver']);
        }

        if (isset($criteria['date']) && null !== $criteria['date']) {
            $date = $criteria['date'];

            if ($date instanceof \DateTimeInterface) {
                $start = (clone $date)->setTime(0, 0, 0);
                $end = (clone $date)->setTime(23, 59, 59);
            } else {
                $start = (new \DateTimeImmutable($date))->setTime(0, 0, 0);
                $end = (new \DateTimeImmutable($date))->setTime(23, 59, 59);
            }

            $qb->andWhere('i.issuedAt BETWEEN :start AND :end')
                ->setParameter('start', $start)
                ->setParameter('end', $end);
        }

        return $qb->getQuery()->getResult();
    }
}

