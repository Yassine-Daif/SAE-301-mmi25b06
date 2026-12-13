<?php

namespace App\Controller;

use App\Bibliotheque\Catalogue;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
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
    public function __construct(
        private readonly Catalogue $catalogue,
        #[Autowire('%kernel.project_dir%/config/bibliotheque/selection.json')]
        private readonly string $fichierSelection,
    ) {
    }

    #[Route('', name: 'app_labo_bibliotheque')]
    public function index(): Response
    {
        return $this->render('labo/bibliotheque/index.html.twig', [
            'groupes' => $this->catalogue->groupes(),
            'niveaux' => $this->catalogue->parNiveauHorsGroupes(),
            'nomsNiveaux' => Catalogue::NIVEAUX,
            'statuts' => Catalogue::STATUTS,
            'selection' => $this->lireSelection(),
        ]);
    }

    /**
     * Enregistre les composants que l'équipe veut utiliser, avec une remarque par composant.
     * Le fichier est versionné : il sert de commande pour l'intégration des pages.
     */
    #[Route('/selection', name: 'app_labo_bibliotheque_selection', methods: ['POST'])]
    public function enregistrerSelection(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('selection', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $connus = $this->catalogue->tous();
        $choisis = array_values(array_intersect(array_keys($connus), $request->request->all('choisis')));
        $notes = array_filter(array_map(
            static fn ($note) => trim((string) $note),
            array_intersect_key($request->request->all('notes'), $connus),
        ));

        if (!is_dir(\dirname($this->fichierSelection))) {
            mkdir(\dirname($this->fichierSelection), 0775, true);
        }
        file_put_contents($this->fichierSelection, json_encode([
            'enregistreeLe' => (new \DateTimeImmutable())->format(\DATE_ATOM),
            'choisis' => $choisis,
            'notes' => $notes,
        ], \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES)."\n");
        $this->addFlash('succes', \sprintf('Sélection enregistrée : %d composant%s.', \count($choisis), \count($choisis) > 1 ? 's' : ''));

        return $this->redirectToRoute('app_labo_bibliotheque');
    }

    /** @return array{choisis: list<string>, notes: array<string, string>, enregistreeLe?: string} */
    private function lireSelection(): array
    {
        $donnees = is_file($this->fichierSelection) ? json_decode((string) file_get_contents($this->fichierSelection), true) : null;

        return \is_array($donnees) ? $donnees + ['choisis' => [], 'notes' => []] : ['choisis' => [], 'notes' => []];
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
