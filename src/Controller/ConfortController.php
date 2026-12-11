<?php

namespace App\Controller;

use App\Service\Confort;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Mode confort pour les seniors : bouton Aa (bascule) et page de réglages d'affichage. */
final class ConfortController extends AbstractController
{
    public function __construct(private readonly Confort $confort)
    {
    }

    #[Route('/confort', name: 'app_confort', methods: ['GET', 'POST'])]
    public function reglages(Request $request): Response
    {
        if ($request->isMethod('POST')) {
            $reponse = $this->redirectToRoute('app_confort');
            $this->confort->enregistrer(
                $reponse,
                $request->getPayload()->getBoolean('actif'),
                $request->getPayload()->getInt('taille', 100),
                $request->getPayload()->getBoolean('contraste'),
            );
            $this->addFlash('success', 'Vos réglages d\'affichage sont enregistrés sur cet appareil.');

            return $reponse;
        }

        return $this->render('confort/reglages.html.twig', ['tailles' => Confort::TAILLES]);
    }

    /** Bouton Aa de l'en-tête : active ou désactive le mode confort et revient sur la même page. */
    #[Route('/confort/basculer', name: 'app_confort_basculer', methods: ['POST'])]
    public function basculer(Request $request): Response
    {
        $retour = $request->getPayload()->getString('retour', '/');
        // On ne revient que vers une adresse de ce site (pas de redirection vers un site externe).
        if (!str_starts_with($retour, '/') || str_starts_with($retour, '//')) {
            $retour = '/';
        }
        $reglages = $this->confort->reglages($request);
        $reponse = new RedirectResponse($retour);
        $this->confort->enregistrer($reponse, !$reglages['actif'], $reglages['actif'] ? $reglages['taille'] : max(125, $reglages['taille']), $reglages['contraste']);

        return $reponse;
    }
}
