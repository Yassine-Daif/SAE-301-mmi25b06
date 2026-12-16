<?php

namespace App\Controller;

use App\Entity\Profil;
use App\Entity\Utilisateur;
use App\Form\InscriptionType;
use App\Service\BadgesEnAttente;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

/**
 * Connexion, déconnexion et création de compte.
 * La vérification du mot de passe est faite par Symfony (form_login dans security.yaml) :
 * ce contrôleur n'affiche que le formulaire et la dernière erreur.
 */
final class SecurityController extends AbstractController
{
    #[Route('/connexion', name: 'app_connexion')]
    public function connexion(AuthenticationUtils $authUtils): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_espace');
        }

        return $this->render('security/connexion.html.twig', [
            'dernier_email' => $authUtils->getLastUsername(),
            'erreur' => $authUtils->getLastAuthenticationError(),
        ]);
    }

    #[Route('/deconnexion', name: 'app_deconnexion')]
    public function deconnexion(): never
    {
        throw new \LogicException('Intercepté par le pare-feu (logout dans security.yaml).');
    }

    #[Route('/inscription', name: 'app_inscription')]
    public function inscription(Request $request, UserPasswordHasherInterface $hasher, EntityManagerInterface $em, Security $security): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_compte');
        }
        $utilisateur = new Utilisateur();
        $form = $this->createForm(InscriptionType::class, $utilisateur);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $utilisateur->setPassword($hasher->hashPassword($utilisateur, $form->get('motDePasse')->getData()));
            // Le titulaire du compte devient le premier profil de la famille.
            $utilisateur->addProfil((new Profil())->setPrenom($utilisateur->getPrenom())->setType(
                $form->get('modeConfort')->getData() ? Profil::TYPE_CONFORT : Profil::TYPE_ADULTE
            ));
            $em->persist($utilisateur);
            $em->flush();

            $security->login($utilisateur, 'form_login', 'main');
            if ($request->getSession()->get(BadgesEnAttente::RETOUR_ZONE)) {
                $this->addFlash('success', 'Bienvenue chez Chou\'zy ! Créez maintenant le profil de votre enfant : il retrouvera ses badges.');

                return $this->redirectToRoute('app_compte_profil_ajouter');
            }
            $this->addFlash('success', 'Bienvenue chez Chou\'zy ! Ajoutez vos enfants pour réserver plus vite et ouvrir leur espace.');

            return $this->redirectToRoute('app_compte');
        }

        return $this->render('security/inscription.html.twig', ['form' => $form]);
    }
}
