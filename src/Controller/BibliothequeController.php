<?php

namespace App\Controller;

use App\Bibliotheque\Catalogue;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Bibliothèque de composants dans le labo (dev seulement) : une fiche par composant, avec un aperçu
 * isolé dans un cadre pour tester les trois largeurs d'écran et les deux univers.
 */
#[Route('/labo/bibliotheque', env: 'dev')]
final class BibliothequeController extends AbstractController
{
    public function __construct(private readonly Catalogue $catalogue)
    {
    }

    #[Route('', name: 'app_labo_bibliotheque')]
    public function index(): Response
    {
        return $this->render('labo/bibliotheque/index.html.twig', [
            'niveaux' => $this->catalogue->parNiveau(),
            'nomsNiveaux' => Catalogue::NIVEAUX,
            'statuts' => Catalogue::STATUTS,
        ]);
    }

    #[Route('/{code}/apercu', name: 'app_labo_bibliotheque_apercu', requirements: ['code' => '[a-z0-9-]+'])]
    public function apercu(string $code, Request $request): Response
    {
        $composant = $this->catalogue->trouver($code) ?? throw new NotFoundHttpException();
        $univers = $request->query->get('univers') === 'enfants' ? 'enfants' : 'adultes';

        return $this->render('labo/bibliotheque/apercu.html.twig', [
            'composant' => $composant,
            'univers' => 'adultes' === $composant['niveau'] ? 'adultes' : ('enfants' === $composant['niveau'] ? 'enfants' : $univers),
        ]);
    }
}
