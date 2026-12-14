<?php

namespace App\Controller;

use App\Bibliotheque\Catalogue;
use App\Bibliotheque\FichesLilian;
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
        private readonly FichesLilian $lilian,
        #[Autowire('%kernel.project_dir%/config/bibliotheque/selection.json')]
        private readonly string $fichierSelection,
    ) {
    }

    #[Route('', name: 'app_labo_bibliotheque')]
    public function index(): Response
    {
        return $this->render('labo/bibliotheque/index.html.twig', [
            // Les fiches de Lilian viennent en premier : c'est là que l'équipe choisit ce qu'on adapte.
            'niveaux' => array_combine(
                array_map(static fn (string $v) => 'lilian-'.$v, array_keys($this->lilian->parVolume())),
                $this->lilian->parVolume(),
            ) + $this->catalogue->parNiveau(),
            'nomsNiveaux' => Catalogue::NIVEAUX + array_combine(
                array_map(static fn (string $v) => 'lilian-'.$v, array_keys(FichesLilian::VOLUMES)),
                array_column(FichesLilian::VOLUMES, 1),
            ),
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
        $connus = $this->catalogue->tous() + $this->lilian->tous();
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

    /**
     * Une fiche de Lilian seule : la page d'origine, dont un script masque tout sauf la fiche demandée.
     * Le fichier de Lilian n'est pas modifié.
     */
    #[Route('/lilian/{volume}/{piece}', name: 'app_labo_bibliotheque_lilian', requirements: ['volume' => 'v[123]', 'piece' => 'heros|\d+'])]
    public function lilian(string $volume, string $piece): Response
    {
        $html = $this->lilian->lirePage($volume) ?? throw new NotFoundHttpException();
        $code = 'lilian-'.$volume.'-'.$piece;
        $script = <<<JS
            <style>html, body { min-height: 0 !important; } body { padding: 0 !important; }</style>
            <script>
            // Le script est à la fin du body : la fiche est déjà lue, inutile d'attendre les polices et les scripts.
            (() => {
                const piece = '{$piece}';
                const cible = piece === 'heros'
                    ? document.querySelector('section.hero, section.hero2')
                    : document.querySelectorAll('article.fiche')[Number(piece)];
                if (!cible) return;
                for (let n = cible; n && n !== document.body; n = n.parentElement) {
                    for (const voisin of n.parentElement.children) {
                        if (voisin !== n && !['SCRIPT', 'STYLE', 'LINK'].includes(voisin.tagName)) voisin.style.display = 'none';
                    }
                }
                if (piece !== 'heros') {
                    cible.parentElement.style.gridTemplateColumns = '1fr';
                    cible.style.gridColumn = 'auto';
                }
                const envoyer = () => parent.postMessage({ bibliotheque: '{$code}', hauteur: document.documentElement.scrollHeight }, location.origin);
                new ResizeObserver(envoyer).observe(document.body);
                addEventListener('load', envoyer);
            })();
            </script>
            JS;
        $html = preg_replace('/<head([^>]*)>/i', '<head$1><base href="/labo-fichiers/lilian/">', $html, 1);
        $html = str_ireplace('</body>', $script.'</body>', $html);

        return new Response($html);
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
