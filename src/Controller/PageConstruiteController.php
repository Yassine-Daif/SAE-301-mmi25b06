<?php

namespace App\Controller;

use App\Bibliotheque\SchemaBlocs;
use App\Repository\PageRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Affiche une page faite avec le constructeur. Une page non publiée n'est visible que par l'équipe. */
final class PageConstruiteController extends AbstractController
{
    #[Route('/pages/{slug}', name: 'app_page_construite', requirements: ['slug' => '[a-z0-9-]+'])]
    public function __invoke(string $slug, PageRepository $pages, SchemaBlocs $schema): Response
    {
        $page = $pages->findOneBy(['slug' => $slug]);
        if (null === $page || (!$page->isPubliee() && !$this->isGranted('ROLE_ADMIN'))) {
            throw $this->createNotFoundException();
        }

        return $this->render('pages_construites/rendu.html.twig', [
            'page' => $page,
            'blocs' => $schema->pourRendu($page->getBlocs()),
        ]);
    }
}
