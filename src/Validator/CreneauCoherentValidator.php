<?php

namespace App\Validator;

use App\Entity\Creneau;
use App\Repository\CreneauRepository;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

final class CreneauCoherentValidator extends ConstraintValidator
{
    public const OUVERTURE = '09:30';
    public const FERMETURE = '21:30';
    /** Jours d'ouverture (1 = lundi … 7 = dimanche). Le vendredi sert aux préparations. */
    public const JOURS = [2, 3, 4, 6];

    public function __construct(private readonly CreneauRepository $creneaux)
    {
    }

    public function validate(mixed $creneau, Constraint $constraint): void
    {
        if (!$constraint instanceof CreneauCoherent) {
            throw new UnexpectedTypeException($constraint, CreneauCoherent::class);
        }
        if (!$creneau instanceof Creneau || !$creneau->getDebut() || !$creneau->getFin() || Creneau::STATUT_ANNULE === $creneau->getStatut()) {
            return;
        }
        foreach ($this->plages($creneau) as [$debut, $fin]) {
            if (!\in_array((int) $debut->format('N'), self::JOURS, true)) {
                $this->context->buildViolation('Pas d\'atelier le {{ jour }} : l\'atelier est fermé le dimanche et le lundi, et le vendredi sert aux préparations.')
                    ->setParameter('{{ jour }}', $debut->format('d/m/Y'))->atPath('debut')->addViolation();

                return;
            }
            if (self::estFerie($debut)) {
                $this->context->buildViolation('L\'atelier est fermé les jours fériés : le {{ jour }} en est un.')
                    ->setParameter('{{ jour }}', $debut->format('d/m/Y'))->atPath('debut')->addViolation();

                return;
            }
            if ($debut->format('H:i') < self::OUVERTURE || $fin->format('H:i') > self::FERMETURE || $fin->format('Y-m-d') !== $debut->format('Y-m-d')) {
                $this->context->buildViolation('Un atelier se tient entre 9 h 30 et 21 h 30.')->atPath('debut')->addViolation();

                return;
            }
        }
        $autre = self::chevauche($creneau, $this->creneaux->findAutour($creneau));
        if ($autre) {
            $this->context->buildViolation('Ce créneau chevauche « {{ atelier }} » le {{ date }} : il n\'y a qu\'un atelier.')
                ->setParameter('{{ atelier }}', (string) $autre->getActivite()?->getTitre())
                ->setParameter('{{ date }}', $autre->getDebut()->format('d/m/Y à H:i'))
                ->atPath('debut')->addViolation();
        }
    }

    /**
     * Plages réellement occupées, jour par jour. Un stage de plusieurs jours (du mardi 9 h 30 au jeudi 12 h 30)
     * occupe chaque matinée, pas les après-midi ni les nuits entre deux.
     *
     * @return list<array{\DateTimeImmutable, \DateTimeImmutable}>
     */
    public static function plages(Creneau $c): array
    {
        $debut = $c->getDebut();
        $fin = $c->getFin();
        if ($debut->format('Y-m-d') === $fin->format('Y-m-d')) {
            return [[$debut, $fin]];
        }
        $duree = $fin->setDate((int) $debut->format('Y'), (int) $debut->format('m'), (int) $debut->format('d'));
        $minutes = $duree > $debut ? (int) (($duree->getTimestamp() - $debut->getTimestamp()) / 60) : (int) ($c->getActivite()?->getDureeMinutes() ?? 60);
        $plages = [];
        for ($jour = $debut; $jour->format('Y-m-d') <= $fin->format('Y-m-d'); $jour = $jour->modify('+1 day')) {
            $plages[] = [$jour, $jour->modify("+$minutes minutes")];
        }

        return $plages;
    }

    /** Jours fériés en France : dates fixes, plus lundi de Pâques, Ascension et lundi de Pentecôte. */
    public static function estFerie(\DateTimeInterface $jour): bool
    {
        $annee = (int) $jour->format('Y');
        // Date de Pâques (algorithme de Meeus), l'extension PHP calendar n'est pas installée.
        $a = $annee % 19;
        $b = intdiv($annee, 100);
        $c = $annee % 100;
        $h = (19 * $a + $b - intdiv($b, 4) - intdiv($b - intdiv($b + 8, 25) + 1, 3) + 15) % 30;
        $l = (32 + 2 * ($b % 4) + 2 * intdiv($c, 4) - $h - $c % 4) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $paques = new \DateTimeImmutable(\sprintf('%d-%d-%d', $annee, intdiv($h + $l - 7 * $m + 114, 31), ($h + $l - 7 * $m + 114) % 31 + 1));
        $feries = ['01-01', '05-01', '05-08', '07-14', '08-15', '11-01', '11-11', '12-25'];
        foreach (['+1 day', '+39 days', '+50 days'] as $ecart) {
            $feries[] = $paques->modify($ecart)->format('m-d');
        }

        return \in_array($jour->format('m-d'), $feries, true);
    }

    /** @param iterable<Creneau> $autres */
    public static function chevauche(Creneau $creneau, iterable $autres): ?Creneau
    {
        $miennes = self::plages($creneau);
        foreach ($autres as $autre) {
            if ($autre === $creneau || ($creneau->getId() && $autre->getId() === $creneau->getId()) || Creneau::STATUT_ANNULE === $autre->getStatut()) {
                continue;
            }
            foreach (self::plages($autre) as [$d2, $f2]) {
                foreach ($miennes as [$d1, $f1]) {
                    if ($d1 < $f2 && $d2 < $f1) {
                        return $autre;
                    }
                }
            }
        }

        return null;
    }
}
