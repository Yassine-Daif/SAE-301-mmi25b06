<?php

namespace App\Controller\Admin;

use App\Entity\Reservation;
use App\Service\ReservationService;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * Réservations. Le gérant ne les crée pas et ne les modifie pas à la main : tout passe par
 * ReservationService (annuler, encaisser), pour garder les places et la liste d'attente justes.
 *
 * @extends AbstractCrudController<Reservation>
 */
class ReservationCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly CsrfTokenManagerInterface $csrf,
        private readonly ReservationService $service,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Reservation::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Réservation')
            ->setEntityLabelInPlural('Réservations')
            ->setDefaultSort(['dateCreation' => 'DESC'])
            ->setDateTimeFormat('d MMM yyyy, HH:mm')
            ->setSearchFields(['numero', 'utilisateur.nom', 'utilisateur.prenom', 'utilisateur.email', 'remarques']);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(ChoiceFilter::new('statut')->setChoices(Reservation::STATUTS)->canSelectMultiple())
            ->add('creneau');
    }

    public function configureActions(Actions $actions): Actions
    {
        $annuler = Action::new('annulerReservation', 'Annuler et rembourser', 'fa fa-ban')
            ->linkToRoute('admin_reservation_annuler', fn (Reservation $r): array => [
                'id' => $r->getId(),
                'token' => $this->csrf->getToken('annuler'.$r->getId())->getValue(),
            ])
            ->renderAsForm()
            ->asDangerAction()
            ->askConfirmation('Annuler cette réservation ? Le client est remboursé et prévenu par e-mail ; la place est proposée à la liste d\'attente.')
            ->displayIf(static fn (Reservation $r): bool => !\in_array($r->getStatut(), [Reservation::STATUT_ANNULEE, Reservation::STATUT_EXPIREE], true));
        $encaisser = Action::new('encaisser', 'Encaissé sur place', 'fa fa-euro-sign')
            ->linkToRoute('admin_reservation_encaisser', fn (Reservation $r): array => [
                'id' => $r->getId(),
                'token' => $this->csrf->getToken('encaisser'.$r->getId())->getValue(),
            ])
            ->renderAsForm()
            ->asSuccessAction()
            ->displayIf(static fn (Reservation $r): bool => Reservation::STATUT_SUR_PLACE === $r->getStatut());

        return $actions
            ->disable(Action::NEW, Action::EDIT, Action::DELETE)
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_DETAIL, $encaisser)
            ->add(Crud::PAGE_DETAIL, $annuler);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('numero', 'N°');
        yield AssociationField::new('creneau', 'Créneau');
        yield AssociationField::new('utilisateur', 'Client');
        yield IntegerField::new('nbPlaces', 'Places');
        yield ChoiceField::new('statut')->setChoices(Reservation::STATUTS)->renderAsBadges([
            Reservation::STATUT_CONFIRMEE => 'success',
            Reservation::STATUT_SUR_PLACE => 'warning',
            Reservation::STATUT_LISTE_ATTENTE => 'info',
            Reservation::STATUT_PLACE_PROPOSEE => 'primary',
            Reservation::STATUT_ANNULEE => 'secondary',
            Reservation::STATUT_EXPIREE => 'secondary',
        ]);
        yield MoneyField::new('montantTotal', 'Total')->setCurrency('EUR')->setStoredAsCents();
        yield DateTimeField::new('dateCreation', 'Réservée le')->hideOnIndex();
        yield CollectionField::new('participants')->onlyOnDetail();
        yield CollectionField::new('lignes', 'Formules')->onlyOnDetail();
        yield MoneyField::new('montantReduction', 'Réductions')->setCurrency('EUR')->setStoredAsCents()->onlyOnDetail();
        yield TextField::new('codeReduction', 'Code utilisé')->onlyOnDetail();
        yield MoneyField::new('montantCarteCadeau', 'Payé par carte cadeau')->setCurrency('EUR')->setStoredAsCents()->onlyOnDetail();
        yield ChoiceField::new('modePaiement', 'Paiement')->setChoices(Reservation::PAIEMENTS)->onlyOnDetail();
        yield DateTimeField::new('datePaiement', 'Payée le')->onlyOnDetail();
        yield TextareaField::new('remarques', 'Allergies / remarques')->onlyOnDetail();
        yield IntegerField::new('nbReports', 'Reports')->onlyOnDetail();
        yield DateTimeField::new('expirationProposition', 'Place proposée jusqu\'au')->onlyOnDetail();
        yield DateTimeField::new('dateAnnulation', 'Annulée le')->onlyOnDetail();
        yield MoneyField::new('montantRembourse', 'Remboursé')->setCurrency('EUR')->setStoredAsCents()->onlyOnDetail();
    }

    #[AdminRoute('/{id}/annuler', name: 'annuler', options: ['methods' => ['POST']])]
    public function annuler(Reservation $reservation, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('annuler'.$reservation->getId(), $request->query->getString('token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            $this->addFlash('success', $this->service->annuler($reservation, true));
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('admin_reservation_detail', ['entityId' => $reservation->getId()]);
    }

    #[AdminRoute('/{id}/encaisser', name: 'encaisser', options: ['methods' => ['POST']])]
    public function encaisser(Reservation $reservation, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('encaisser'.$reservation->getId(), $request->query->getString('token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            $this->service->encaisserSurPlace($reservation);
            $this->addFlash('success', 'Paiement sur place enregistré.');
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('admin_reservation_detail', ['entityId' => $reservation->getId()]);
    }
}
