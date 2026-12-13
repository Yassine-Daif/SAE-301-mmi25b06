<?php

namespace App\Controller;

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

    #[Route('/questions-frequentes', name: 'app_faq')]
    public function questionsFrequentes(): Response
    {
        return $this->render('pages/questions_frequentes.html.twig');
    }

    #[Route('/contact', name: 'app_contact')]
    public function contact(): Response
    {
        return $this->render('pages/contact.html.twig');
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
