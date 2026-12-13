<?php

namespace App\Controller\Admin;

use App\Entity\Commande;
use App\Entity\Creneau;
use App\Entity\Produit;
use App\Entity\Reservation;
use App\Repository\CommandeRepository;
use App\Repository\CreneauRepository;
use App\Repository\ProduitRepository;
use App\Repository\ReservationRepository;
use App\Service\ReservationService;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Back-office du gérant, à l'adresse /admin.
 * La page d'accueil répond à « qu'est-ce que je dois faire aujourd'hui ? ».
 */
#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
#[IsGranted('ROLE_ADMIN')]
class DashboardController extends AbstractDashboardController
{
    public function __construct(
        private readonly CreneauRepository $creneaux,
        private readonly ReservationRepository $reservations,
        private readonly CommandeRepository $commandes,
        private readonly ProduitRepository $produits,
        private readonly ReservationService $service,
    ) {
    }

    public function index(): Response
    {
        $this->service->expirerPropositions();
        $aujourdhui = new \DateTimeImmutable('today');
        $prochains = $this->creneaux->findEntre(new \DateTimeImmutable(), $aujourdhui->modify('+30 days'));
        $ouverts = array_filter($prochains, static fn (Creneau $c) => Creneau::STATUT_ANNULE !== $c->getStatut());

        return $this->render('admin/tableau_de_bord.html.twig', [
            'du_jour' => array_filter($this->creneaux->findEntre($aujourdhui, $aujourdhui->modify('+1 day')), static fn (Creneau $c) => Creneau::STATUT_ANNULE !== $c->getStatut()),
            'presque_complets' => array_filter($ouverts, static fn (Creneau $c) => $c->isComplet() || $c->isPresqueComplet()),
            'attentes' => array_filter($ouverts, static fn (Creneau $c) => \count($c->getListeAttente()) > 0
                || $c->getReservations()->exists(static fn ($i, Reservation $r) => Reservation::STATUT_PLACE_PROPOSEE === $r->getStatut())),
            'commandes' => $this->commandes->findBy(['statut' => Commande::STATUT_A_PREPARER], ['dateCommande' => 'ASC']),
            'stocks_bas' => array_filter($this->produits->findBy(['actif' => true], ['stock' => 'ASC']), static fn (Produit $p) => $p->isStockBas() || !$p->isEnStock()),
            'a_encaisser' => $this->reservations->count(['statut' => Reservation::STATUT_SUR_PLACE]),
        ]);
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('Chou\'zy · Gestion')
            ->setLocales(['fr']);
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Aujourd\'hui', 'fa fa-house');

        yield MenuItem::section('Ateliers');
        yield MenuItem::linkTo(CreneauCrudController::class, 'Créneaux', 'fa fa-calendar');
        yield MenuItem::linkTo(ReservationCrudController::class, 'Réservations', 'fa fa-ticket');
        yield MenuItem::linkTo(ActiviteCrudController::class, 'Ateliers', 'fa fa-chalkboard-user');
        yield MenuItem::linkTo(TarifCrudController::class, 'Tarifs', 'fa fa-tags');
        yield MenuItem::linkTo(ReductionCrudController::class, 'Réductions et codes', 'fa fa-percent');

        yield MenuItem::section('Boutique');
        yield MenuItem::linkTo(CommandeCrudController::class, 'Commandes', 'fa fa-bag-shopping');
        yield MenuItem::linkTo(ProduitCrudController::class, 'Produits et stocks', 'fa fa-box');
        yield MenuItem::linkTo(CategorieCrudController::class, 'Rayons', 'fa fa-folder');
        yield MenuItem::linkTo(CarteCadeauCrudController::class, 'Cartes cadeaux', 'fa fa-gift');

        yield MenuItem::section('Zone enfants');
        yield MenuItem::linkTo(RecetteCrudController::class, 'Recettes et étapes', 'fa fa-book-open');
        yield MenuItem::linkTo(BadgeCrudController::class, 'Badges', 'fa fa-medal');
        yield MenuItem::linkTo(DefiCrudController::class, 'Défis', 'fa fa-star');

        yield MenuItem::section('Contacts');
        yield MenuItem::linkTo(UtilisateurCrudController::class, 'Clients', 'fa fa-users');
        yield MenuItem::linkTo(PartenaireCrudController::class, 'Partenaires', 'fa fa-handshake');

        yield MenuItem::section('Site');
        yield MenuItem::linkToRoute('Constructeur de pages', 'fa fa-layer-group', 'app_constructeur');

        yield MenuItem::section();
        yield MenuItem::linkToRoute('Voir le site', 'fa fa-arrow-up-right-from-square', 'app_accueil');
    }
}
