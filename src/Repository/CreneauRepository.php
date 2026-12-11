<?php

namespace App\Repository;

use App\Entity\Creneau;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Creneau>
 */
class CreneauRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Creneau::class);
    }

    /** @return list<Creneau> créneaux (non annulés) entre deux dates, avec activité et réservations */
    public function findEntre(\DateTimeImmutable $debut, \DateTimeImmutable $fin, ?string $public = null): array
    {
        $qb = $this->createQueryBuilder('c')
            ->addSelect('a', 'r')
            ->join('c.activite', 'a')
            ->leftJoin('c.reservations', 'r')
            ->andWhere('c.debut >= :debut AND c.debut < :fin')
            ->andWhere('c.statut != :annule')
            ->andWhere('a.actif = true')
            ->setParameter('debut', $debut)->setParameter('fin', $fin)
            ->setParameter('annule', Creneau::STATUT_ANNULE)
            ->orderBy('c.debut', 'ASC');
        if ($public) {
            $qb->andWhere('a.public = :public')->setParameter('public', $public);
        }

        return $qb->getQuery()->getResult();
    }

    /** @return list<Creneau> prochains créneaux ouverts */
    public function findProchains(int $nombre = 6): array
    {
        return $this->createQueryBuilder('c')
            ->addSelect('a')
            ->join('c.activite', 'a')
            ->andWhere('c.debut > :maintenant')->setParameter('maintenant', new \DateTimeImmutable())
            ->andWhere('c.statut = :ouvert')->setParameter('ouvert', Creneau::STATUT_OUVERT)
            ->andWhere('a.actif = true')
            ->orderBy('c.debut', 'ASC')
            // pas de jointure sur les réservations ici : avec une limite, Doctrine couperait les collections
            ->setMaxResults($nombre)
            ->getQuery()->getResult();
    }

    /** Autres créneaux ouverts de la même activité, pour un report. @return list<Creneau> */
    public function findPourReport(Creneau $creneau): array
    {
        return $this->createQueryBuilder('c')
            ->addSelect('r')
            ->leftJoin('c.reservations', 'r')
            ->andWhere('c.activite = :activite')->setParameter('activite', $creneau->getActivite())
            ->andWhere('c != :creneau')->setParameter('creneau', $creneau)
            ->andWhere('c.debut > :maintenant')->setParameter('maintenant', new \DateTimeImmutable())
            ->andWhere('c.statut = :ouvert')->setParameter('ouvert', Creneau::STATUT_OUVERT)
            ->orderBy('c.debut', 'ASC')
            ->getQuery()->getResult();
    }
}
