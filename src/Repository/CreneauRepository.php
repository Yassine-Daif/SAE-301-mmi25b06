<?php

namespace App\Repository;

use App\Entity\Activite;
use App\Entity\Creneau;
use App\Entity\Recette;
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
    /** Créneaux non annulés qui touchent les mêmes jours que celui-ci (pour vérifier qu'ils ne se chevauchent pas). */
    public function findAutour(Creneau $creneau): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.debut < :fin AND c.fin > :debut')
            ->andWhere('c.statut != :annule')
            ->setParameter('debut', $creneau->getDebut()->setTime(0, 0))
            ->setParameter('fin', $creneau->getFin()->setTime(23, 59, 59))
            ->setParameter('annule', Creneau::STATUT_ANNULE)
            ->getQuery()->getResult();
    }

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
            ->orderBy('c.debut');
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
            ->orderBy('c.debut')
            // pas de jointure sur les réservations ici : avec une limite, Doctrine couperait les collections
            ->setMaxResults($nombre)
            ->getQuery()->getResult();
    }

    /** @return list<Creneau> prochains créneaux réservables des ateliers « mode confort » (réservation guidée) */
    public function findProchainsConfort(int $nombre = 6): array
    {
        $creneaux = $this->createQueryBuilder('c')
            ->addSelect('a')
            ->join('c.activite', 'a')
            ->andWhere('a.public = :confort')->setParameter('confort', Activite::PUBLIC_CONFORT)
            ->andWhere('c.debut > :maintenant')->setParameter('maintenant', new \DateTimeImmutable())
            ->andWhere('c.statut = :ouvert')->setParameter('ouvert', Creneau::STATUT_OUVERT)
            ->andWhere('a.actif = true')
            ->orderBy('c.debut')
            ->setMaxResults($nombre * 2)
            ->getQuery()->getResult();

        // Les créneaux complets ne sont pas proposés (maquette « Réservation guidée, étape 2 »).
        return \array_slice(array_values(array_filter($creneaux, static fn (Creneau $c) => $c->isReservable())), 0, $nombre);
    }

    /** @return list<Creneau> prochaines soirées animées par un partenaire (page « Événements et partenaires ») */
    public function findEvenements(int $nombre = 6): array
    {
        return $this->createQueryBuilder('c')
            ->addSelect('a', 'p')
            ->join('c.activite', 'a')
            ->join('a.partenaire', 'p')
            ->andWhere('c.debut > :maintenant')->setParameter('maintenant', new \DateTimeImmutable())
            ->andWhere('c.statut = :ouvert')->setParameter('ouvert', Creneau::STATUT_OUVERT)
            ->andWhere('a.actif = true')
            ->orderBy('c.debut')
            ->setMaxResults($nombre)
            ->getQuery()->getResult();
    }

    /** Prochain créneau ouvert d'un atelier qui suit cette recette, ou null. */
    public function findProchainPourRecette(Recette $recette): ?Creneau
    {
        return $this->createQueryBuilder('c')
            ->addSelect('a')
            ->join('c.activite', 'a')
            ->andWhere('a.recette = :recette')->setParameter('recette', $recette)
            ->andWhere('c.debut > :maintenant')->setParameter('maintenant', new \DateTimeImmutable())
            ->andWhere('c.statut = :ouvert')->setParameter('ouvert', Creneau::STATUT_OUVERT)
            ->andWhere('a.actif = true')
            ->orderBy('c.debut')
            ->setMaxResults(1)
            ->getQuery()->getOneOrNullResult();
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
            ->orderBy('c.debut')
            ->getQuery()->getResult();
    }
}
