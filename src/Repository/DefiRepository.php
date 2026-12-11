<?php

namespace App\Repository;

use App\Entity\Defi;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Defi>
 */
class DefiRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Defi::class);
    }

    /** Le défi dont la période contient aujourd'hui. */
    public function findEnCours(): ?Defi
    {
        $aujourdhui = new \DateTimeImmutable('today');

        return $this->createQueryBuilder('d')
            ->andWhere('d.dateDebut <= :jour AND d.dateFin >= :jour')->setParameter('jour', $aujourdhui)
            ->orderBy('d.dateDebut', \SortDirection::Descending)
            ->setMaxResults(1)
            ->getQuery()->getOneOrNullResult();
    }
}
