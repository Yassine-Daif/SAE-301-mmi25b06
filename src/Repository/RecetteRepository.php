<?php

namespace App\Repository;

use App\Entity\Recette;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Recette>
 */
class RecetteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Recette::class);
    }

    /** @return list<Recette> */
    public function findVisibles(bool $enfants): array
    {
        return $this->createQueryBuilder('r')
            ->andWhere($enfants ? 'r.visibleEnfants = true' : 'r.visibleGrands = true')
            ->orderBy('r.titre', 'ASC')
            ->getQuery()->getResult();
    }
}
