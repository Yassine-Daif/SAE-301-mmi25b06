<?php

namespace App\Controller;

use App\Entity\Recette;
use App\Repository\CreneauRepository;
use App\Repository\PartenaireRepository;
use App\Repository\RecetteRepository;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Contenus de la zone grands : recettes et page « Événements et partenaires ». */
final class RecetteController extends AbstractController
{
    #[Route('/recettes', name: 'app_recettes')]
    public function liste(RecetteRepository $recettes): Response
    {
        return $this->render('recette/liste.html.twig', ['recettes' => $recettes->findVisibles(false)]);
    }

    #[Route('/recettes/{slug}', name: 'app_recette')]
    public function fiche(#[MapEntity(mapping: ['slug' => 'slug'])] Recette $recette, CreneauRepository $creneaux): Response
    {
        if (!$recette->isVisibleGrands()) {
            throw $this->createNotFoundException();
        }

        return $this->render('recette/fiche.html.twig', ['recette' => $recette, 'creneau' => $creneaux->findProchainPourRecette($recette)]);
    }

    #[Route('/partenaires', name: 'app_partenaires')]
    public function partenaires(PartenaireRepository $partenaires, CreneauRepository $creneaux): Response
    {
        return $this->render('recette/partenaires.html.twig', [
            'partenaires' => $partenaires->findBy(['visible' => true], ['nom' => 'ASC']),
            'evenements' => $creneaux->findEvenements(),
        ]);
    }
}
