<?php

namespace App\Controller;

use App\Entity\MessageContact;
use App\Form\ContactType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Accueil de la zone grands (maquette 01 V2) et pages d'information du pied de page.
 */
final class PagesController extends AbstractController
{
    #[Route('/entre-grands', name: 'app_entre_grands')]
    public function entreGrands(Request $request): Response
    {
        $request->getSession()->set(AccueilController::SESSION_PORTE, 'grands');

        return $this->render('pages/entre_grands.html.twig');
    }

    #[Route('/qui-sommes-nous', name: 'app_qui_sommes_nous')]
    public function quiSommesNous(): Response
    {
        return $this->render('pages/qui_sommes_nous.html.twig');
    }

    /** Les questions fréquentes sont sous les offres : l'ancienne adresse y renvoie (liens déjà partagés). */
    #[Route('/questions-frequentes', name: 'app_faq')]
    public function questionsFrequentes(): Response
    {
        return $this->redirectToRoute('app_offres', ['_fragment' => 'faq'], Response::HTTP_MOVED_PERMANENTLY);
    }

    /** Le message est enregistré pour le back-office (Messages), où le gérant le lit et y répond par e-mail. */
    #[Route('/contact', name: 'app_contact', methods: ['GET', 'POST'])]
    public function contact(Request $request, EntityManagerInterface $em): Response
    {
        $message = new MessageContact();
        $form = $this->createForm(ContactType::class, $message);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($message);
            $em->flush();
            $this->addFlash('success', 'Merci, votre message est bien envoyé. Nous vous répondons par e-mail, en général sous deux jours.');

            return $this->redirectToRoute('app_contact');
        }

        return $this->render('pages/contact.html.twig', ['form' => $form], new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    #[Route('/accessibilite', name: 'app_accessibilite')]
    public function accessibilite(): Response
    {
        return $this->render('pages/accessibilite.html.twig');
    }

    #[Route('/mentions-legales', name: 'app_mentions_legales')]
    public function mentionsLegales(): Response
    {
        return $this->render('pages/mentions_legales.html.twig');
    }

    #[Route('/confidentialite', name: 'app_confidentialite')]
    public function confidentialite(): Response
    {
        return $this->render('pages/confidentialite.html.twig');
    }
}
