<?php

namespace App\Repository;

use App\Entity\Activite;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Activite>
 */
class ActiviteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Activite::class);
    }

    /**
     * Ateliers actifs du catalogue, avec leurs tarifs et créneaux chargés en une seule requête
     * (évite une requête par carte : le « problème N+1 »).
     *
     * @return list<Activite>
     */
    public function findCatalogue(?string $public = null, ?string $niveau = null): array
    {
        $qb = $this->createQueryBuilder('a')
            ->addSelect('t', 'c', 'r')
            ->leftJoin('a.tarifs', 't')
            ->leftJoin('a.creneaux', 'c')
            ->leftJoin('c.reservations', 'r')
            ->andWhere('a.actif = true')
            ->orderBy('a.titre', 'ASC');
        if ($public) {
            $qb->andWhere('a.public = :public')->setParameter('public', $public);
        }
        if ($niveau) {
            $qb->andWhere('a.niveau = :niveau')->setParameter('niveau', $niveau);
        }

        return $qb->getQuery()->getResult();
    }

    /** @return list<Activite> ateliers que la zone enfants peut montrer (enfants, duo, famille, grands-parents) */
    public function findPourEnfants(): array
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.actif = true')
            ->andWhere('a.public != :adulte')->setParameter('adulte', Activite::PUBLIC_ADULTE)
            ->orderBy('a.titre', 'ASC')
            ->getQuery()->getResult();
    }
}
