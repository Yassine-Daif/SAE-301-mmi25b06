<?php

namespace App\Controller\Admin;

use App\Entity\Creneau;
use App\Entity\Participant;
use App\Form\SerieCreneauxType;
use App\Service\ReservationService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\DateTimeFilter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * Créneaux : capacité et conditions propres à chaque séance.
 * Actions en plus : appel du jour (tablette), annulation d'un créneau, création d'une série.
 *
 * @extends AbstractCrudController<Creneau>
 */
class CreneauCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly CsrfTokenManagerInterface $csrf,
        private readonly ReservationService $reservations,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Creneau::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Créneau')
            ->setEntityLabelInPlural('Créneaux')
            ->setDefaultSort(['debut' => 'ASC'])
            ->setDateTimeFormat('EEE d MMM yyyy, HH:mm')
            ->setHelp(Crud::PAGE_INDEX, 'Créneaux à venir. Utilisez le filtre « Début » pour voir les anciens.');
    }

    /** Par défaut, la liste montre seulement les créneaux à venir (sauf si un filtre est choisi). */
    public function createIndexQueryBuilder(SearchDto $searchDto, EntityDto $entityDto, FieldCollection $fields, FilterCollection $filters): QueryBuilder
    {
        $qb = parent::createIndexQueryBuilder($searchDto, $entityDto, $fields, $filters);
        if (!$searchDto->getAppliedFilters()) {
            $qb->andWhere('entity.debut >= :aujourdhui')->setParameter('aujourdhui', new \DateTimeImmutable('today'));
        }

        return $qb;
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('activite')->add(DateTimeFilter::new('debut', 'Début'))->add('statut');
    }

    public function configureActions(Actions $actions): Actions
    {
        $appel = Action::new('appel', 'Appel', 'fa fa-clipboard-check')->linkToCrudAction('appel');
        $serie = Action::new('serie', 'Créer une série', 'fa fa-calendar-plus')->linkToCrudAction('serie')->createAsGlobalAction()->asPrimaryAction();
        $annuler = Action::new('annulerCreneau', 'Annuler le créneau', 'fa fa-ban')
            ->linkToRoute('admin_creneau_annuler', fn (Creneau $c): array => [
                'id' => $c->getId(),
                'token' => $this->csrf->getToken('annuler-creneau'.$c->getId())->getValue(),
            ])
            ->renderAsForm()
            ->asDangerAction()
            ->askConfirmation('Annuler ce créneau ? Toutes les réservations seront annulées et remboursées, et les clients prévenus par e-mail.')
            ->displayIf(static fn (Creneau $c): bool => Creneau::STATUT_ANNULE !== $c->getStatut() && !$c->isPasse());

        return $actions
            ->add(Crud::PAGE_INDEX, $appel)
            ->add(Crud::PAGE_DETAIL, $appel)
            ->add(Crud::PAGE_INDEX, $serie)
            ->add(Crud::PAGE_DETAIL, $annuler)
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            // Un créneau avec des réservations ne se supprime pas : on l'annule.
            ->update(Crud::PAGE_INDEX, Action::DELETE, static fn (Action $a) => $a->displayIf(static fn (Creneau $c) => $c->getReservations()->isEmpty()))
            ->update(Crud::PAGE_DETAIL, Action::DELETE, static fn (Action $a) => $a->displayIf(static fn (Creneau $c) => $c->getReservations()->isEmpty()));
    }

    public function configureFields(string $pageName): iterable
    {
        yield FormField::addFieldset('Séance');
        yield AssociationField::new('activite', 'Atelier');
        yield DateTimeField::new('debut', 'Début');
        yield DateTimeField::new('fin')->hideOnIndex();
        yield TextField::new('animateur')->setRequired(false)->hideOnIndex()->setHelp('Vide = animateur de l\'atelier.');
        yield ChoiceField::new('statut')->setChoices(Crud::PAGE_INDEX === $pageName || Crud::PAGE_DETAIL === $pageName
            ? Creneau::STATUTS
            : array_diff(Creneau::STATUTS, [Creneau::STATUT_ANNULE]))
            ->renderAsBadges([Creneau::STATUT_OUVERT => 'success', Creneau::STATUT_FERME => 'secondary', Creneau::STATUT_ANNULE => 'danger']);

        yield FormField::addFieldset('Places et conditions');
        yield IntegerField::new('capacite', 'Places')->hideOnIndex();
        yield IntegerField::new('placesRestantes', 'Remplissage')->hideOnForm()
            ->formatValue(static fn ($v, Creneau $c): string => \sprintf('%d / %d%s', $c->getPlacesPrises(), $c->getCapacite(),
                ($n = \count($c->getListeAttente())) ? " · $n en attente" : ''));
        yield IntegerField::new('enfantsMax', 'Enfants max')->setRequired(false)->hideOnIndex()->setHelp('Vide = pas de limite propre aux enfants.');
        yield IntegerField::new('ageMin', 'Âge minimum')->setRequired(false)->hideOnIndex()->setHelp('Vide = âge de l\'atelier.');
        yield ChoiceField::new('accompagnementObligatoire', 'Adulte obligatoire')
            ->setChoices(['Comme l\'atelier' => null, 'Oui' => true, 'Non' => false])
            ->setRequired(false)->hideOnIndex();
        yield DateTimeField::new('dateLimiteReservation', 'Réservation jusqu\'au')->setRequired(false)->hideOnIndex()
            ->setHelp('Vide = jusqu\'au début de la séance.');
        yield IntegerField::new('delaiAnnulationHeures', 'Annulation gratuite (heures avant)')->hideOnIndex();
        yield IntegerField::new('listeAttenteMax', 'Liste d\'attente max')->hideOnIndex();
    }

    /** Appel du jour sur tablette : cocher les présents. */
    #[AdminRoute('/{id}/appel', name: 'appel', options: ['methods' => ['GET', 'POST']])]
    public function appel(Creneau $creneau, Request $request, EntityManagerInterface $em): Response
    {
        $participants = [];
        foreach ($creneau->getReservationsOccupantes() as $reservation) {
            foreach ($reservation->getParticipants() as $p) {
                $participants[] = $p;
            }
        }
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('appel'.$creneau->getId(), $request->getPayload()->getString('_token'))) {
                throw $this->createAccessDeniedException();
            }
            $presents = array_map('intval', $request->getPayload()->all('presents'));
            foreach ($participants as $p) {
                $p->setPresent(\in_array($p->getId(), $presents, true));
            }
            $em->flush();
            $this->addFlash('success', \sprintf('Appel enregistré : %d présent(s) sur %d.', \count($presents), \count($participants)));

            return $this->redirectToRoute('admin_creneau_appel', ['id' => $creneau->getId()]);
        }

        return $this->render('admin/appel.html.twig', [
            'creneau' => $creneau,
            'participants' => $participants,
            'presents' => \count(array_filter($participants, static fn (Participant $p) => $p->isPresent())),
        ]);
    }

    #[AdminRoute('/{id}/annuler', name: 'annuler', options: ['methods' => ['POST']])]
    public function annuler(Creneau $creneau, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('annuler-creneau'.$creneau->getId(), $request->query->getString('token'))) {
            throw $this->createAccessDeniedException();
        }
        $nb = $this->reservations->annulerCreneau($creneau);
        $this->addFlash('success', \sprintf('Créneau annulé. %d réservation(s) annulée(s) et remboursée(s), clients prévenus.', $nb));

        return $this->redirectToRoute('admin_creneau_detail', ['entityId' => $creneau->getId()]);
    }

    /** Crée d'un coup les créneaux d'un atelier sur une période (ex. tous les mercredis à 14 h jusqu'en juin). */
    #[AdminRoute('/serie', name: 'serie', options: ['methods' => ['GET', 'POST']])]
    public function serie(Request $request, EntityManagerInterface $em, ValidatorInterface $validator): Response
    {
        // « Doubler le créneau » (tableau de bord) : la série reprend l'atelier, le jour et les places du créneau complet,
        // et commence à l'heure où il finit.
        $modele = $request->query->getInt('creneau') ? $em->find(Creneau::class, $request->query->getInt('creneau')) : null;
        $form = $this->createForm(SerieCreneauxType::class, $modele ? [
            'activite' => $modele->getActivite(),
            'heure' => $modele->getFin(),
            'jours' => [(int) $modele->getDebut()->format('N')],
            'capacite' => $modele->getCapacite(),
            'enfantsMax' => $modele->getEnfantsMax(),
        ] : null);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $d = $form->getData();
            [$h, $m] = array_map('intval', explode(':', $d['heure']->format('H:i')));
            $nb = 0;
            $sautes = [];
            for ($jour = $d['du']; $jour <= $d['au']; $jour = $jour->modify('+1 day')) {
                if (!\in_array((int) $jour->format('N'), $d['jours'], true)) {
                    continue;
                }
                $debut = $jour->setTime($h, $m);
                $creneau = (new Creneau())
                    ->setActivite($d['activite'])
                    ->setDebut($debut)
                    ->setFin($debut->modify('+'.$d['activite']->getDureeMinutes().' minutes'))
                    ->setCapacite($d['capacite'])
                    ->setEnfantsMax($d['enfantsMax']);
                // Un jour où l'atelier est déjà pris (ou hors horaires) est sauté, et signalé au gérant.
                $erreurs = $validator->validate($creneau);
                if (\count($erreurs) > 0) {
                    $sautes[] = $erreurs[0]->getMessage();
                    continue;
                }
                $em->persist($creneau);
                ++$nb;
            }
            $em->flush();
            $this->addFlash('success', \sprintf('%d créneau(x) créé(s) pour « %s ».', $nb, $d['activite']->getTitre()));
            foreach ($sautes as $message) {
                $this->addFlash('warning', 'Jour sauté : '.$message);
            }

            return $this->redirectToRoute('admin_creneau_index');
        }

        return $this->render('admin/serie.html.twig', ['form' => $form]);
    }
}
