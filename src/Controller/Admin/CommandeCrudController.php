<?php

namespace App\Controller\Admin;

use App\Entity\Commande;
use App\Repository\CommandeRepository;
use App\Service\CommandeService;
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
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/** Commandes de la boutique : à préparer, prête (e-mail au client), retirée, annulée (remise en stock). @extends AbstractCrudController<Commande> */
class CommandeCrudController extends AbstractCrudController
{
    /** Statut cible => [libellé du bouton, icône, statuts de départ possibles] */
    private const PASSAGES = [
        Commande::STATUT_PRETE => ['Prête à retirer', 'fa fa-box', [Commande::STATUT_A_PREPARER]],
        Commande::STATUT_RETIREE => ['Retirée', 'fa fa-check', [Commande::STATUT_A_PREPARER, Commande::STATUT_PRETE]],
        Commande::STATUT_ANNULEE => ['Annuler (remise en stock)', 'fa fa-ban', [Commande::STATUT_A_PREPARER, Commande::STATUT_PRETE]],
    ];

    public function __construct(
        private readonly CsrfTokenManagerInterface $csrf,
        private readonly CommandeService $service,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Commande::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Commande')
            ->setEntityLabelInPlural('Commandes')
            ->setDefaultSort(['dateCommande' => 'DESC'])
            ->setDateTimeFormat('d MMM yyyy, HH:mm')
            ->setSearchFields(['numero', 'utilisateur.nom', 'utilisateur.email']);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('statut');
    }

    public function configureActions(Actions $actions): Actions
    {
        $actions->disable(Action::NEW, Action::EDIT, Action::DELETE)->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, Action::new('suivi', 'Suivi en colonnes', 'fa fa-table-columns')->linkToCrudAction('suivi')->createAsGlobalAction());
        foreach (self::PASSAGES as $statut => [$libelle, $icone, $depuis]) {
            $action = Action::new('statut_'.$statut, $libelle, $icone)
                ->linkToRoute('admin_commande_statut', fn (Commande $c): array => [
                    'id' => $c->getId(),
                    'statut' => $statut,
                    'token' => $this->csrf->getToken('statut'.$c->getId())->getValue(),
                ])
                ->renderAsForm()
                ->displayIf(static fn (Commande $c): bool => \in_array($c->getStatut(), $depuis, true));
            if (Commande::STATUT_ANNULEE === $statut) {
                $action->asDangerAction()->askConfirmation('Annuler la commande ? Les articles reviennent en stock.');
            }
            $actions->add(Crud::PAGE_DETAIL, $action);
        }

        return $actions;
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('numero', 'N°');
        yield AssociationField::new('utilisateur', 'Client');
        yield DateTimeField::new('dateCommande', 'Passée le');
        yield ChoiceField::new('statut')->setChoices(Commande::STATUTS)->renderAsBadges([
            Commande::STATUT_A_PREPARER => 'warning',
            Commande::STATUT_PRETE => 'info',
            Commande::STATUT_RETIREE => 'success',
            Commande::STATUT_ANNULEE => 'secondary',
        ]);
        yield MoneyField::new('total')->setCurrency('EUR')->setStoredAsCents();
        yield CollectionField::new('lignes', 'Articles')->onlyOnDetail();
    }

    #[AdminRoute('/{id}/statut/{statut}', name: 'statut', options: ['methods' => ['POST']])]
    public function statut(Commande $commande, string $statut, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('statut'.$commande->getId(), $request->query->getString('token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            $this->service->changerStatut($commande, $statut);
            $this->addFlash('success', 'Commande '.$commande->getNumero().' : '.$commande->getStatutLibelle().'.');
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        if ('suivi' === $request->query->getString('retour')) {
            return $this->redirectToRoute('admin_commande_suivi');
        }

        return $this->redirectToRoute('admin_commande_detail', ['entityId' => $commande->getId()]);
    }

    /**
     * Suivi des commandes en trois colonnes : à préparer, prête, retirée. Un bouton fait passer la commande
     * à la colonne suivante. La colonne « Retirée » montre seulement les 7 derniers jours.
     */
    #[AdminRoute('/suivi', name: 'suivi', options: ['methods' => ['GET']])]
    public function suivi(CommandeRepository $repository): Response
    {
        $commandes = $repository->createQueryBuilder('c')
            ->addSelect('u', 'l')
            ->join('c.utilisateur', 'u')
            ->leftJoin('c.lignes', 'l')
            ->andWhere('c.statut IN (:enCours) OR (c.statut = :retiree AND c.dateCommande >= :semaine)')
            ->setParameter('enCours', [Commande::STATUT_A_PREPARER, Commande::STATUT_PRETE])
            ->setParameter('retiree', Commande::STATUT_RETIREE)
            ->setParameter('semaine', new \DateTimeImmutable('-7 days'))
            ->orderBy('c.dateCommande')
            ->getQuery()->getResult();

        $colonnes = [Commande::STATUT_A_PREPARER => [], Commande::STATUT_PRETE => [], Commande::STATUT_RETIREE => []];
        foreach ($commandes as $commande) {
            $colonnes[$commande->getStatut()][] = $commande;
        }
        $jetons = [];
        foreach ($commandes as $commande) {
            $jetons[$commande->getId()] = $this->csrf->getToken('statut'.$commande->getId())->getValue();
        }

        return $this->render('admin/commandes.html.twig', ['colonnes' => $colonnes, 'jetons' => $jetons]);
    }
}
