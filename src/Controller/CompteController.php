<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Entity\DemandeEnfant;
use App\Entity\Profil;
use App\Entity\Reservation;
use App\Entity\Utilisateur;
use App\Form\InformationsType;
use App\Form\ProfilType;
use App\Repository\CarteCadeauRepository;
use App\Repository\DemandeEnfantRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Espace parent / mon compte : famille et demandes des enfants, réservations, commandes,
 * cartes cadeaux et informations. Tout /compte est réservé aux connectés (access_control).
 * Chaque action vérifie que l'objet appartient bien au compte connecté.
 */
#[Route('/compte')]
#[IsGranted('ROLE_USER')]
final class CompteController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    #[Route('', name: 'app_compte')]
    public function famille(DemandeEnfantRepository $demandes): Response
    {
        $utilisateur = $this->utilisateur();
        $maintenant = new \DateTimeImmutable();

        return $this->render('compte/famille.html.twig', [
            'demandes' => $demandes->findBy(['profil' => $utilisateur->getProfils()->toArray(), 'statut' => DemandeEnfant::STATUT_EN_ATTENTE], ['dateDemande' => 'DESC']),
            'prochaines' => array_filter(
                $utilisateur->getReservations()->toArray(),
                static fn (Reservation $r) => $r->getCreneau()->getDebut() > $maintenant && ($r->occupeDesPlaces() || Reservation::STATUT_LISTE_ATTENTE === $r->getStatut())
            ),
        ]);
    }

    #[Route('/demandes/{id}/{reponse}', name: 'app_compte_demande', requirements: ['reponse' => 'oui|non'], methods: ['POST'])]
    public function repondreDemande(DemandeEnfant $demande, string $reponse, Request $request): Response
    {
        if ($demande->getProfil()->getUtilisateur() !== $this->getUser() || !$this->isCsrfTokenValid('demande', $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        if ('non' === $reponse) {
            $demande->setStatut(DemandeEnfant::STATUT_REFUSEE);
            $this->em->flush();
            $this->addFlash('info', \sprintf('Demande de %s refusée pour cette fois.', $demande->getProfil()->getPrenom()));

            return $this->redirectToRoute('app_compte');
        }
        $demande->setStatut(DemandeEnfant::STATUT_ACCEPTEE);
        $this->em->flush();
        $this->addFlash('info', 'Choisissez un créneau pour '.$demande->getProfil()->getPrenom().'.');

        return $this->redirectToRoute('app_atelier', ['slug' => $demande->getActivite()->getSlug()]);
    }

    #[Route('/profils/ajouter', name: 'app_compte_profil_ajouter')]
    #[Route('/profils/{id}/modifier', name: 'app_compte_profil_modifier')]
    public function profil(Request $request, ?Profil $profil = null): Response
    {
        if ($profil && $profil->getUtilisateur() !== $this->getUser()) {
            throw $this->createNotFoundException();
        }
        $profil ??= (new Profil())->setAvatar(ProfilType::AVATARS[0]);
        $form = $this->createForm(ProfilType::class, $profil);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->utilisateur()->addProfil($profil);
            $this->em->flush();
            $this->addFlash('success', \sprintf('Le profil de %s est enregistré.', $profil->getPrenom()));

            return $this->redirectToRoute('app_compte');
        }

        return $this->render('compte/profil.html.twig', ['form' => $form, 'profil' => $profil]);
    }

    #[Route('/profils/{id}/supprimer', name: 'app_compte_profil_supprimer', methods: ['POST'])]
    public function supprimerProfil(Profil $profil, Request $request): Response
    {
        if ($profil->getUtilisateur() !== $this->getUser() || !$this->isCsrfTokenValid('profil-supprimer', $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $this->utilisateur()->removeProfil($profil);
        $this->em->flush();
        $this->addFlash('success', 'Profil supprimé. Ses réservations passées restent dans l\'historique.');

        return $this->redirectToRoute('app_compte');
    }

    #[Route('/reservations', name: 'app_compte_reservations')]
    public function reservations(): Response
    {
        $maintenant = new \DateTimeImmutable();
        $toutes = $this->utilisateur()->getReservations()->toArray();

        return $this->render('compte/reservations.html.twig', [
            'a_venir' => array_filter($toutes, static fn (Reservation $r) => $r->getCreneau()->getDebut() > $maintenant),
            'passees' => array_filter($toutes, static fn (Reservation $r) => $r->getCreneau()->getDebut() <= $maintenant),
        ]);
    }

    #[Route('/commandes', name: 'app_compte_commandes')]
    public function commandes(): Response
    {
        return $this->render('compte/commandes.html.twig', ['commandes' => $this->utilisateur()->getCommandes()]);
    }

    #[Route('/commandes/{numero}', name: 'app_compte_commande')]
    public function commande(#[MapEntity(mapping: ['numero' => 'numero'])] Commande $commande): Response
    {
        if ($commande->getUtilisateur() !== $this->getUser()) {
            throw $this->createNotFoundException();
        }

        return $this->render('compte/commande.html.twig', ['commande' => $commande]);
    }

    #[Route('/cartes-cadeaux', name: 'app_compte_cartes')]
    public function cartes(CarteCadeauRepository $cartes): Response
    {
        return $this->render('compte/cartes.html.twig', ['cartes' => $cartes->findBy(['acheteur' => $this->getUser()], ['dateAchat' => 'DESC'])]);
    }

    #[Route('/informations', name: 'app_compte_informations')]
    public function informations(Request $request, UserPasswordHasherInterface $hasher): Response
    {
        $utilisateur = $this->utilisateur();
        $form = $this->createForm(InformationsType::class, $utilisateur);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            if ($motDePasse = $form->get('nouveauMotDePasse')->getData()) {
                $utilisateur->setPassword($hasher->hashPassword($utilisateur, $motDePasse));
            }
            if ($code = $form->get('codeParentNouveau')->getData()) {
                $utilisateur->setCodeParent($hasher->hashPassword($utilisateur, $code));
            }
            $utilisateur->setInformationsModifieesLe(new \DateTimeImmutable());
            $this->em->flush();
            $this->addFlash('success', 'Vos informations ont bien été enregistrées.');

            return $this->redirectToRoute('app_compte_informations');
        }
        if ($form->isSubmitted()) {
            // Formulaire invalide : on annule les changements faits sur l'objet en mémoire.
            $this->em->refresh($utilisateur);
        }

        return $this->render('compte/informations.html.twig', ['form' => $form]);
    }

    private function utilisateur(): Utilisateur
    {
        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->getUser();

        return $utilisateur;
    }
}
