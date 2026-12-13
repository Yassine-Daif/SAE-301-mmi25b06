<?php

namespace App\Controller\Admin;

use App\Bibliotheque\Catalogue;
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
 * Constructeur de pages : l'équipe empile des blocs de la bibliothèque, règle leurs textes et voit l'aperçu en direct.
 * Sous /admin, donc réservé aux administrateurs (security.yaml).
 */
#[Route('/admin/constructeur')]
final class ConstructeurController extends AbstractController
{
    public function __construct(
        private readonly PageRepository $pages,
        private readonly SchemaBlocs $schema,
        private readonly Catalogue $catalogue,
        private readonly EntityManagerInterface $em,
        private readonly ValidatorInterface $validator,
    ) {
    }

    #[Route('', name: 'app_constructeur', methods: ['GET'])]
    public function liste(): Response
    {
        return $this->render('constructeur/liste.html.twig', [
            'pages' => $this->pages->findBy([], ['modifieeLe' => 'DESC']),
        ]);
    }

    #[Route('/nouvelle', name: 'app_constructeur_nouvelle', methods: ['POST'])]
    public function nouvelle(Request $request): Response
    {
        $this->verifierJeton($request);
        $page = (new Page())
            ->setTitre(trim($request->request->getString('titre')))
            ->setSlug(trim($request->request->getString('slug')))
            ->setUnivers($request->request->getString('univers', 'adultes'))
            ->setRefait($request->request->getString('refait'));
        $erreurs = $this->validator->validate($page);
        if (\count($erreurs) > 0) {
            $this->addFlash('erreur', $erreurs[0]->getPropertyPath().' : '.$erreurs[0]->getMessage());

            return $this->redirectToRoute('app_constructeur');
        }
        $this->em->persist($page);
        $this->em->flush();

        return $this->redirectToRoute('app_constructeur_editer', ['id' => $page->getId()]);
    }

    #[Route('/{id}', name: 'app_constructeur_editer', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function editer(Page $page): Response
    {
        $blocs = array_filter($this->catalogue->parNiveau()['blocs'] ?? [], fn (array $b) => isset($this->schema->champs()[$b['code']]));

        return $this->render('constructeur/editer.html.twig', [
            'page' => $page,
            'blocs' => array_values($blocs),
            'champs' => $this->schema->champs(),
            'images' => $this->schema->images(),
        ]);
    }

    #[Route('/{id}', name: 'app_constructeur_enregistrer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function enregistrer(Page $page, Request $request): Response
    {
        $this->verifierJeton($request);
        $page->setTitre(trim($request->request->getString('titre')))
            ->setSlug(trim($request->request->getString('slug')))
            ->setUnivers($request->request->getString('univers', 'adultes'))
            ->setRefait($request->request->getString('refait'))
            ->setPubliee($request->request->getBoolean('publiee'))
            ->setBlocs($this->lireBlocs($request));
        $erreurs = $this->validator->validate($page);
        if (\count($erreurs) > 0) {
            $this->addFlash('erreur', $erreurs[0]->getPropertyPath().' : '.$erreurs[0]->getMessage());
        } else {
            $this->em->flush();
            $this->addFlash('succes', 'Page enregistrée.');
        }

        return $this->redirectToRoute('app_constructeur_editer', ['id' => $page->getId()]);
    }

    /** Aperçu des blocs pas encore enregistrés : le formulaire de l'éditeur poste ici, dans le cadre d'aperçu. */
    #[Route('/{id}/apercu', name: 'app_constructeur_apercu', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function apercu(Page $page, Request $request): Response
    {
        $copie = (clone $page)->setUnivers($request->request->getString('univers', $page->getUnivers()));

        return $this->render('pages_construites/rendu.html.twig', [
            'page' => $copie,
            'blocs' => $this->schema->pourRendu($this->lireBlocs($request)),
            'apercu' => true,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'app_constructeur_supprimer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function supprimer(Page $page, Request $request): Response
    {
        $this->verifierJeton($request);
        $this->em->remove($page);
        $this->em->flush();
        $this->addFlash('succes', 'Page supprimée.');

        return $this->redirectToRoute('app_constructeur');
    }

    /** @return list<array{code: string, reglages: array<string, mixed>}> seulement les blocs et réglages connus */
    private function lireBlocs(Request $request): array
    {
        $donnees = json_decode($request->request->getString('blocs', '[]'), true);
        $champs = $this->schema->champs();
        $blocs = [];
        foreach (\is_array($donnees) ? $donnees : [] as $bloc) {
            $code = \is_array($bloc) ? (string) ($bloc['code'] ?? '') : '';
            if (!isset($champs[$code])) {
                continue;
            }
            $reglages = \is_array($bloc['reglages'] ?? null) ? array_intersect_key($bloc['reglages'], $champs[$code]) : [];
            $blocs[] = ['code' => $code, 'reglages' => array_map(static fn ($v) => \is_scalar($v) ? $v : '', $reglages)];
        }

        return $blocs;
    }

    private function verifierJeton(Request $request): void
    {
        if (!$this->isCsrfTokenValid('constructeur', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide, rechargez la page.');
        }
    }
}
