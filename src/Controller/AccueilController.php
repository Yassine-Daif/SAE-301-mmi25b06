<?php

namespace App\Controller;

use App\Entity\Profil;
use App\Entity\Utilisateur;
use App\Repository\CreneauRepository;
use App\Repository\ProfilRepository;
use App\Service\Confort;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Entrée commune : on n'y demande pas l'âge, chacun choisit selon son intention
 * (cuisiner avec les enfants, réserver un atelier, acheter, offrir).
 * Quand la famille est connectée, « Qui cuisine aujourd'hui ? » ouvre le bon espace.
 */
final class AccueilController extends AbstractController
{
    public const SESSION_PROFIL = 'profil_actif';
    /** Dernière porte choisie (« enfants » ou « grands ») : l'accueil propose d'y retourner. */
    public const SESSION_PORTE = 'porte';

    #[Route('/', name: 'app_accueil')]
    public function index(CreneauRepository $creneaux, Request $request, Confort $confort): Response
    {
        // Maquette 05 « Accueil confort » : en mode confort, l'accueil n'a que trois grandes actions.
        if ($confort->reglages($request)['actif']) {
            // Le constructeur ne remplace pas cet accueil : en mode confort, il garde ses trois grandes actions.
            return $this->render('confort/accueil.html.twig', ['conseille' => $creneaux->findProchainsConfort(1)[0] ?? null, 'sans_constructeur' => true]);
        }

        return $this->render('accueil/index.html.twig', [
            'prochains' => $creneaux->findProchains(4),
            'porte' => $request->hasPreviousSession() ? $request->getSession()->get(self::SESSION_PORTE) : null,
        ]);
    }

    #[Route('/profils', name: 'app_profils')]
    #[IsGranted('ROLE_USER')]
    public function profils(): Response
    {
        return $this->render('accueil/profils.html.twig');
    }

    #[Route('/profils/{id}/choisir', name: 'app_profil_choisir', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function choisir(Profil $profil, Request $request, Confort $confort): Response
    {
        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->getUser();
        if ($profil->getUtilisateur() !== $utilisateur || !$this->isCsrfTokenValid('profil', $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $request->getSession()->set(self::SESSION_PROFIL, $profil->getId());

        if ($profil->isEnfant()) {
            return $this->redirectToRoute('app_enfants');
        }
        $reponse = $this->redirectToRoute('app_entre_grands');
        // Le profil « mode confort » active tout seul le grand affichage.
        if (Profil::TYPE_CONFORT === $profil->getType()) {
            $reglages = $confort->reglages($request);
            $confort->enregistrer($reponse, true, max(125, $reglages['taille']), $reglages['contraste']);
        }

        return $reponse;
    }

    /** Après connexion : le gérant va au back-office, une famille avec plusieurs profils choisit qui cuisine. */
    #[Route('/espace', name: 'app_espace')]
    #[IsGranted('ROLE_USER')]
    public function espace(ProfilRepository $profils): Response
    {
        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->getUser();
        if ($utilisateur->isAdmin()) {
            return $this->redirectToRoute('admin');
        }

        return $profils->count(['utilisateur' => $utilisateur]) > 1
            ? $this->redirectToRoute('app_profils')
            : $this->redirectToRoute('app_compte');
    }
}
