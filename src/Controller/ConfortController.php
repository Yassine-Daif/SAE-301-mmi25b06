<?php

namespace App\Controller;

use App\Repository\CreneauRepository;
use App\Repository\TarifRepository;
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

    /** Formules proposées à l'étape 1 de la réservation guidée : code du tarif => [titre, détail]. */
    private const FORMULES_GUIDEES = [
        'grand_parent_enfant' => 'Atelier avec mes petits-enfants',
        'confort' => 'Cours pour moi, à un rythme doux',
    ];

    /** Réservation guidée, étape 1 (maquette 05) : une question, trois grandes réponses. */
    #[Route('/confort/reserver', name: 'app_confort_reserver')]
    public function reserver(TarifRepository $tarifs): Response
    {
        return $this->render('confort/reserver_atelier.html.twig', [
            'formules' => array_filter(array_map(
                static fn (string $code) => $tarifs->findOneBy(['code' => $code, 'actif' => true]),
                array_combine(array_keys(self::FORMULES_GUIDEES), array_keys(self::FORMULES_GUIDEES)),
            )),
            'titres' => self::FORMULES_GUIDEES,
        ]);
    }

    /** Étape 2 : les jours où il reste de la place, écrits en toutes lettres. */
    #[Route('/confort/reserver/jour', name: 'app_confort_reserver_jour')]
    public function reserverJour(Request $request, CreneauRepository $creneaux): Response
    {
        $formule = $request->query->getString('formule');
        if ('offrir' === $formule) {
            return $this->redirectToRoute('app_offrir');
        }
        if (!isset(self::FORMULES_GUIDEES[$formule])) {
            $this->addFlash('info', 'Choisissez d\'abord un atelier.');

            return $this->redirectToRoute('app_confort_reserver');
        }

        return $this->render('confort/reserver_jour.html.twig', [
            'formule' => $formule,
            'creneaux' => $creneaux->findProchainsConfort(),
        ]);
    }

    /** Fin de l'étape 2 : la suite (participants, récapitulatif, paiement) est la réservation habituelle, en grand. */
    #[Route('/confort/reserver/suite', name: 'app_confort_reserver_suite')]
    public function reserverSuite(Request $request): Response
    {
        $creneau = $request->query->getInt('creneau');
        if (!$creneau) {
            $this->addFlash('info', 'Choisissez un jour.');

            return $this->redirectToRoute('app_confort_reserver_jour', ['formule' => $request->query->getString('formule')]);
        }

        return $this->redirectToRoute('app_reservation_participants', ['id' => $creneau, 'formule' => $request->query->getString('formule')]);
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
