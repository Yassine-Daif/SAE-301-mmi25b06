<?php

namespace App\Repository;

use App\Entity\Produit;
use App\Entity\Categorie;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Produit>
 */
class ProduitRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Produit::class);
    }

    /** @return list<Produit> */
    public function findBoutique(?Categorie $categorie = null): array
    {
        $qb = $this->createQueryBuilder('p')
            ->addSelect('c')
            ->leftJoin('p.categorie', 'c')
            ->andWhere('p.actif = true')
            ->orderBy('p.enAvant', \SortDirection::Descending)->addOrderBy('p.nom');
        if ($categorie) {
            $qb->andWhere('p.categorie = :categorie')->setParameter('categorie', $categorie);
        }

        return $qb->getQuery()->getResult();
    }
}
