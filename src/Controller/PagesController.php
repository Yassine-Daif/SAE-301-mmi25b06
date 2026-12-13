<?php

namespace App\Controller;

use App\Entity\Activite;
use App\Entity\Creneau;
use App\Repository\ActiviteRepository;
use App\Repository\CreneauRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Espace adultes (maquette « 08 · L'espace adultes ») et pages d'information du pied de page.
 */
final class PagesController extends AbstractController
{
    #[Route('/entre-grands', name: 'app_entre_grands')]
    public function entreGrands(CreneauRepository $creneaux, ActiviteRepository $activites, Request $request): Response
    {
        $request->getSession()->set(AccueilController::SESSION_PORTE, 'grands');

        // Un seul créneau par cours : le prochain où il reste de la place.
        $prochains = [];
        $maintenant = new \DateTimeImmutable();
        foreach ($creneaux->findEntre($maintenant, $maintenant->modify('+4 months'), Activite::PUBLIC_ADULTE) as $creneau) {
            /** @var Creneau $creneau */
            $id = $creneau->getActivite()->getId();
            if (!isset($prochains[$id]) && $creneau->isReservable() && !$creneau->isComplet()) {
                $prochains[$id] = $creneau;
            }
        }

        return $this->render('pages/entre_grands.html.twig', [
            'prochains' => \array_slice(array_values($prochains), 0, 3),
            'cours' => $activites->findCatalogue(Activite::PUBLIC_ADULTE),
        ]);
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
