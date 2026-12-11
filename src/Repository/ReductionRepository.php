<?php

namespace App\Repository;

use App\Entity\Reduction;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Reduction>
 */
class ReductionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reduction::class);
    }

    /** La règle automatique « 2e enfant » si elle est active. */
    public function findFratrie(): ?Reduction
    {
        return $this->findOneBy(['regle' => Reduction::REGLE_FRATRIE, 'actif' => true]);
    }

    public function findParCode(string $code): ?Reduction
    {
        return $this->findOneBy(['regle' => Reduction::REGLE_CODE, 'code' => mb_strtoupper(trim($code))]);
    }
}
