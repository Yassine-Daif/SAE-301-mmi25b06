<?php

namespace App\Controller\Admin;

use App\Bibliotheque\PagesDecoupees;
use App\Bibliotheque\SchemaBlocs;
use App\Entity\Page;
use App\Repository\PageRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Constructeur de pages : l'équipe modifie toutes les pages du site, ou en crée, dans un éditeur de blocs
 * qui montre la vraie page dans un cadre (templates/constructeur/editer.html.twig, constructeur_controller.js).
 * Sous /admin, donc réservé aux administrateurs (security.yaml).
 */
#[Route('/admin/constructeur')]
final class ConstructeurController extends AbstractController
{
    public function __construct(
        private readonly PageRepository $pages,
        private readonly SchemaBlocs $schema,
        private readonly PagesDecoupees $decoupees,
        private readonly EntityManagerInterface $em,
        private readonly ValidatorInterface $validator,
    ) {
    }

    #[Route('', name: 'app_constructeur', methods: ['GET'])]
    public function liste(): Response
    {
        $refaites = [];
        $nouvelles = [];
        foreach ($this->pages->findBy([], ['modifieeLe' => 'DESC']) as $page) {
            if (null !== $page->getRefait()) {
                $refaites[$page->getRefait()] ??= $page;
            } else {
                $nouvelles[] = $page;
            }
        }

        return $this->render('constructeur/liste.html.twig', ['refaites' => $refaites, 'nouvelles' => $nouvelles]);
    }

    /**
     * Ouvre une page du site dans l'éditeur. La première fois, elle devient un brouillon : une page fixe arrive
     * découpée en blocs (PagesDecoupees), une page qui calcule son contenu arrive avec un nœud « contenu ».
     */
    #[Route('/site/{route}', name: 'app_constructeur_site', requirements: ['route' => 'app_[a-z_]+'], methods: ['POST'])]
    public function site(string $route, Request $request): Response
    {
        $this->verifierJeton($request);
        if (!isset(Page::PAGES_DU_SITE[$route])) {
            throw $this->createNotFoundException();
        }
        $page = $this->pages->findOneBy(['refait' => $route]);
        if (null === $page) {
            $page = (new Page())
                ->setTitre(Page::PAGES_DU_SITE[$route])
                ->setSlug('site-'.strtr(substr($route, 4), '_', '-'))
                ->setUnivers('app_enfants' === $route ? 'enfants' : 'adultes')
                ->setRefait($route)
                ->setBlocs($this->decoupees->arbre($route) ?? [['id' => 'contenu', 'code' => 'contenu', 'reglages' => []]]);
            $this->em->persist($page);
            $this->em->flush();
        }

        return $this->redirectToRoute('app_constructeur_editer', ['id' => $page->getId()]);
    }

    #[Route('/nouvelle', name: 'app_constructeur_nouvelle', methods: ['POST'])]
    public function nouvelle(Request $request): Response
    {
        $this->verifierJeton($request);
        $page = (new Page())
            ->setTitre(trim($request->request->getString('titre')))
            ->setSlug(trim($request->request->getString('slug')))
            ->setUnivers($request->request->getString('univers', 'adultes'));
        $erreur = $this->erreur($page);
        if (null !== $erreur) {
            $this->addFlash('erreur', $erreur);

            return $this->redirectToRoute('app_constructeur');
        }
        $this->em->persist($page);
        $this->em->flush();

        return $this->redirectToRoute('app_constructeur_editer', ['id' => $page->getId()]);
    }

    #[Route('/{id}', name: 'app_constructeur_editer', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function editer(Page $page): Response
    {
        $adresse = $page->getRefait() ? $this->generateUrl($page->getRefait()) : $this->generateUrl('app_page_construite', ['slug' => $page->getSlug()]);

        return $this->render('constructeur/editer.html.twig', [
            'page' => $page,
            'adresse' => $adresse,
            'cadre' => $adresse.'?constructeur='.$page->getId(),
            'palette' => $this->schema->palette(),
            'champs' => $this->schema->champs(),
            'noms' => array_column($this->schema->palette(), 'nom', 'code'),
            'conteneurs' => SchemaBlocs::CONTENEURS,
            'images' => $this->schema->images(),
        ]);
    }

    /** L'éditeur envoie la page entière ; il attend du JSON. Un formulaire classique (sans JavaScript) est redirigé. */
    #[Route('/{id}', name: 'app_constructeur_enregistrer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function enregistrer(Page $page, Request $request): Response
    {
        $this->verifierJeton($request);
        $page->setTitre(trim($request->request->getString('titre')))
            ->setSlug(trim($request->request->getString('slug')))
            ->setUnivers($request->request->getString('univers', 'adultes'))
            ->setPubliee($request->request->getBoolean('publiee'))
            ->setBlocs($this->schema->nettoyer(json_decode($request->request->getString('blocs', '[]'), true)));
        $message = $this->erreur($page);
        if (null === $message) {
            $this->em->flush();
        } else {
            $this->em->refresh($page);
        }
        if ('json' === $request->getPreferredFormat()) {
            return $this->json(['ok' => null === $message, 'message' => $message ?? ($page->isPubliee() ? 'Enregistré et publié.' : 'Brouillon enregistré.')], null === $message ? 200 : 422);
        }
        $this->addFlash(null === $message ? 'succes' : 'erreur', $message ?? 'Page enregistrée.');

        return $this->redirectToRoute('app_constructeur_editer', ['id' => $page->getId()]);
    }

    /** Les blocs pas encore enregistrés, rendus avec leurs repères d'édition : l'éditeur les pose dans son cadre. */
    #[Route('/{id}/fragment', name: 'app_constructeur_fragment', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function fragment(Page $page, Request $request): Response
    {
        $this->verifierJeton($request);

        return $this->render('constructeur/_arbre.html.twig', [
            'noeuds' => $this->schema->pourRendu($this->schema->nettoyer(json_decode($request->request->getString('blocs', '[]'), true))),
            'edition' => true,
            'contenu' => null,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'app_constructeur_supprimer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function supprimer(Page $page, Request $request): Response
    {
        $this->verifierJeton($request);
        $this->em->remove($page);
        $this->em->flush();
        $this->addFlash('succes', null !== $page->getRefait() ? 'La page du site est revenue à sa version d\'origine.' : 'Page supprimée.');

        return $this->redirectToRoute('app_constructeur');
    }

    /** La première erreur de la page, avec le nom du champ tel que l'éditeur l'affiche. */
    private function erreur(Page $page): ?string
    {
        $erreurs = $this->validator->validate($page);
        if (0 === \count($erreurs)) {
            return null;
        }
        $champ = ['titre' => 'Titre', 'slug' => 'Adresse', 'univers' => 'Univers'][$erreurs[0]->getPropertyPath()] ?? 'Page';

        return $champ.' : '.$erreurs[0]->getMessage();
    }

    private function verifierJeton(Request $request): void
    {
        if (!$this->isCsrfTokenValid('constructeur', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide, rechargez la page.');
        }
    }
}
