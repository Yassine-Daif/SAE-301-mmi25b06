<?php

namespace App\Controller;

use App\Entity\Activite;
use App\Entity\DemandeEnfant;
use App\Entity\Defi;
use App\Entity\Profil;
use App\Entity\Recette;
use App\Entity\Utilisateur;
use App\Repository\ActiviteRepository;
use App\Repository\BadgeRepository;
use App\Repository\DefiRepository;
use App\Repository\DemandeEnfantRepository;
use App\Repository\RecetteRepository;
use App\Service\BadgeService;
use App\Service\ZoneEnfants;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Zone enfants (parcours A, tablette en paysage) : recettes pas à pas, badges, défi, labo, ateliers.
 * Aucun prix ni paiement ici. Ouverte aussi sans compte (mode invité, sans sauvegarde des badges).
 */
#[Route('/enfants')]
final class EnfantsController extends AbstractController
{
    public function __construct(private readonly ZoneEnfants $zone)
    {
    }

    #[Route('', name: 'app_enfants')]
    public function accueil(Request $request, DefiRepository $defis, RecetteRepository $recettes): Response
    {
        // Arrivée depuis « Qui cuisine aujourd'hui ? » avec un profil enfant.
        if (!$this->zone->isActive() && $id = $request->getSession()->get(AccueilController::SESSION_PROFIL)) {
            $profil = $this->profilsEnfants()[$id] ?? null;
            if ($profil) {
                $this->zone->entrer($profil);
            }
        }
        if (!$this->zone->isActive()) {
            // On ne demande que le prénom, et seulement s'il y a plusieurs enfants. Le mode « À deux » est celui
            // par défaut ; l'interrupteur de l'en-tête le change à tout moment.
            $enfants = $this->profilsEnfants();
            if (\count($enfants) > 1) {
                return $this->render('enfants/choisir.html.twig', ['enfants' => $enfants]);
            }
            $this->zone->entrer($enfants ? reset($enfants) : null, ZoneEnfants::MODE_DUO);
        }
        $request->getSession()->set(AccueilController::SESSION_PORTE, 'enfants');

        return $this->afficher('enfants/accueil.html.twig', [
            'defi' => $defis->findEnCours(),
            'recettes' => \array_slice($recettes->findVisibles(true), 0, 3),
        ]);
    }

    #[Route('/entrer', name: 'app_enfants_entrer', methods: ['POST'])]
    public function entrer(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('enfants', $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $profil = $this->profilsEnfants()[$request->getPayload()->getInt('profil')] ?? null;
        $this->zone->entrer($profil, $request->getPayload()->getString('mode'));
        if ($profil) {
            $request->getSession()->set(AccueilController::SESSION_PROFIL, $profil->getId());
        }

        return $this->redirectToRoute('app_enfants');
    }

    /** Interrupteur « À deux / Tout seul » de l'en-tête : le mode suit l'autonomie, pas l'âge. */
    #[Route('/mode', name: 'app_enfants_mode', methods: ['POST'])]
    public function mode(Request $request): Response
    {
        if ($this->isCsrfTokenValid('enfants', $request->getPayload()->getString('_token'))) {
            $this->zone->changerMode($request->getPayload()->getString('mode'));
        }
        $retour = $request->getPayload()->getString('retour');

        return str_starts_with($retour, '/enfants') ? $this->redirect($retour) : $this->redirectToRoute('app_enfants');
    }

    #[Route('/recettes', name: 'app_enfants_recettes')]
    public function recettes(RecetteRepository $recettes): Response
    {
        return $this->afficher('enfants/recettes.html.twig', ['recettes' => $recettes->findVisibles(true)]);
    }

    #[Route('/recettes/{slug}', name: 'app_enfants_recette')]
    public function recette(#[MapEntity(mapping: ['slug' => 'slug'])] Recette $recette): Response
    {
        $this->verifierVisible($recette);

        return $this->afficher('enfants/recette.html.twig', ['recette' => $recette]);
    }

    #[Route('/recettes/{slug}/etape/{n}', name: 'app_enfants_recette_etape', requirements: ['n' => '\d+'])]
    public function etape(#[MapEntity(mapping: ['slug' => 'slug'])] Recette $recette, int $n): Response
    {
        $this->verifierVisible($recette);
        $etapes = $recette->getEtapes()->getValues();
        if ($n < 1 || $n > \count($etapes)) {
            return $this->redirectToRoute('app_enfants_recette', ['slug' => $recette->getSlug()]);
        }

        return $this->afficher('enfants/etape.html.twig', [
            'recette' => $recette,
            'etape' => $etapes[$n - 1],
            'n' => $n,
            'total' => \count($etapes),
        ]);
    }

    #[Route('/recettes/{slug}/bravo', name: 'app_enfants_recette_bravo')]
    public function bravo(#[MapEntity(mapping: ['slug' => 'slug'])] Recette $recette, Request $request, BadgeService $badges): Response
    {
        $this->verifierVisible($recette);
        // POST : la recette est terminée, on enregistre puis on redirige (un rechargement ne la compte pas deux fois).
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('enfants', $request->getPayload()->getString('_token'))) {
                throw $this->createAccessDeniedException();
            }
            $profil = $this->zone->profil();
            $gagnes = $profil ? $badges->recetteTerminee($profil, $recette) : [];
            $request->getSession()->set('badges_gagnes', array_map(static fn ($b) => $b->getId(), $gagnes));

            return $this->redirectToRoute('app_enfants_recette_bravo', ['slug' => $recette->getSlug()]);
        }
        $ids = $request->getSession()->remove('badges_gagnes') ?? [];
        $gagnes = $this->zone->profil() ? array_filter(
            array_map(static fn ($o) => $o->getBadge(), $this->zone->profil()->getBadgesObtenus()->toArray()),
            static fn ($b) => \in_array($b->getId(), $ids, true),
        ) : [];

        return $this->afficher('enfants/bravo.html.twig', ['recette' => $recette, 'gagnes' => $gagnes]);
    }

    #[Route('/badges', name: 'app_enfants_badges')]
    public function badges(BadgeRepository $badges): Response
    {
        return $this->afficher('enfants/badges.html.twig', ['badges' => $badges->findBy([], ['ordre' => 'ASC'])]);
    }

    #[Route('/defi', name: 'app_enfants_defi')]
    public function defi(DefiRepository $defis): Response
    {
        return $this->afficher('enfants/defi.html.twig', ['defi' => $defis->findEnCours()]);
    }

    #[Route('/defi/{id}/reussi', name: 'app_enfants_defi_reussi', methods: ['POST'])]
    public function defiReussi(Defi $defi, Request $request, BadgeService $badges): Response
    {
        if (!$this->isCsrfTokenValid('enfants', $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $profil = $this->zone->profil();
        if (!$profil) {
            $this->addFlash('info', 'Bravo ! Demande à un parent de te connecter pour garder ton badge.');
        } elseif ($defi->getBadge() && $badges->defiReussi($profil, $defi->getBadge())) {
            $this->addFlash('success', 'Bravo ! Tu as gagné le badge « '.$defi->getBadge()->getNom().' » !');
        } else {
            $this->addFlash('success', 'Bravo, défi réussi !');
        }

        return $this->redirectToRoute('app_enfants_badges');
    }

    #[Route('/labo', name: 'app_enfants_labo')]
    public function labo(): Response
    {
        return $this->afficher('enfants/labo.html.twig');
    }

    /**
     * Shou'zy Games, les mini-jeux de Jovany : un projet statique à part (sous-module git dans
     * public/jeux/shouzy-games), affiché dans un cadre pour garder l'en-tête et le bouton Quitter.
     */
    #[Route('/jeux', name: 'app_enfants_jeux')]
    public function jeux(): Response
    {
        return $this->afficher('enfants/jeux.html.twig');
    }

    #[Route('/ateliers', name: 'app_enfants_ateliers')]
    public function ateliers(ActiviteRepository $activites, DemandeEnfantRepository $demandes): Response
    {
        $profil = $this->zone->profil();

        return $this->afficher('enfants/ateliers.html.twig', [
            'activites' => $activites->findPourEnfants(),
            'demandees' => $profil ? array_map(
                static fn (DemandeEnfant $d) => $d->getActivite()->getId(),
                $demandes->findBy(['profil' => $profil, 'statut' => DemandeEnfant::STATUT_EN_ATTENTE]),
            ) : [],
        ]);
    }

    /** « Montre à tes parents » : la demande apparaît dans l'espace parent. */
    #[Route('/ateliers/{id}/demander', name: 'app_enfants_demander', methods: ['POST'])]
    public function demander(Activite $activite, Request $request, DemandeEnfantRepository $demandes, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('enfants', $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $profil = $this->zone->profil();
        if (!$profil) {
            $this->addFlash('info', 'Montre cet atelier à un parent : il pourra le réserver.');
        } elseif (!$demandes->findOneBy(['profil' => $profil, 'activite' => $activite, 'statut' => DemandeEnfant::STATUT_EN_ATTENTE])) {
            $em->persist((new DemandeEnfant())->setProfil($profil)->setActivite($activite));
            $em->flush();
            $this->addFlash('success', 'C\'est envoyé ! Tes parents verront ta demande.');
        }

        return $this->redirectToRoute('app_enfants_ateliers');
    }

    /** Sortie de la zone : code parent à 4 chiffres si le compte en a un. */
    #[Route('/quitter', name: 'app_enfants_quitter')]
    public function quitter(Request $request, PasswordHasherFactoryInterface $hashers): Response
    {
        if (!$this->zone->isVerrouillee()) {
            $this->zone->quitter();

            return $this->redirectToRoute($this->getUser() ? 'app_espace' : 'app_accueil');
        }
        $erreur = null;
        if ($request->isMethod('POST')) {
            /** @var Utilisateur $parent */
            $parent = $this->getUser();
            $code = $request->getPayload()->getString('code');
            if ($this->isCsrfTokenValid('quitter', $request->getPayload()->getString('_token'))
                && $hashers->getPasswordHasher($parent)->verify($parent->getCodeParent(), $code)) {
                $this->zone->quitter();
                $request->getSession()->remove(AccueilController::SESSION_PROFIL);

                return $this->redirectToRoute('app_espace');
            }
            $erreur = 'Ce n\'est pas le bon code.';
        }

        return $this->afficher('enfants/quitter.html.twig', ['erreur' => $erreur]);
    }

    // ------------------------------------------------------------------ outils

    private function afficher(string $template, array $variables = []): Response
    {
        return $this->render($template, $variables + [
            'profil_enfant' => $this->zone->profil(),
            'mode' => $this->zone->mode(),
        ]);
    }

    /** @return array<int, Profil> profils enfants du compte connecté, par id */
    private function profilsEnfants(): array
    {
        $utilisateur = $this->getUser();
        $enfants = [];
        if ($utilisateur instanceof Utilisateur) {
            foreach ($utilisateur->getProfilsEnfants() as $p) {
                $enfants[$p->getId()] = $p;
            }
        }

        return $enfants;
    }

    private function verifierVisible(Recette $recette): void
    {
        if (!$recette->isVisibleEnfants()) {
            throw $this->createNotFoundException();
        }
    }
}
