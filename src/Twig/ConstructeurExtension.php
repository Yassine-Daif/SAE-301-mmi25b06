<?php

namespace App\Twig;

use App\Bibliotheque\SchemaBlocs;
use App\Repository\PageRepository;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * page_du_site() : la page du constructeur qui remplace le contenu de la page affichée, s'il y en a une.
 * Pour une page du site (accueil, catalogue…), c'est la page publiée qui la refait.
 * Avec « ?constructeur=<id> », un administrateur voit la page <id> en mode édition, même en brouillon :
 * c'est ce que charge le cadre de l'éditeur.
 */
final class ConstructeurExtension extends AbstractExtension
{
    public function __construct(
        private readonly RequestStack $requetes,
        private readonly PageRepository $pages,
        private readonly SchemaBlocs $schema,
        private readonly AuthorizationCheckerInterface $autorisations,
    ) {
    }

    public function getFunctions(): array
    {
        return [new TwigFunction('page_du_site', $this->pageDuSite(...))];
    }

    /** @return array{noeuds: list<array<string, mixed>>, edition: bool, avec_contenu: bool}|null */
    public function pageDuSite(): ?array
    {
        $requete = $this->requetes->getMainRequest();
        if (null === $requete) {
            return null;
        }
        $edition = $requete->query->has('constructeur') && $this->autorisations->isGranted('ROLE_ADMIN');
        $route = (string) $requete->attributes->get('_route');
        $page = match (true) {
            $edition => $this->pages->find($requete->query->getInt('constructeur')),
            'app_page_construite' === $route => $this->pages->findOneBy(['slug' => $requete->attributes->get('slug'), 'refait' => null]),
            default => $this->pages->findOneBy(['refait' => $route, 'publiee' => true]),
        };
        if (null === $page) {
            return null;
        }

        return [
            'noeuds' => $this->schema->pourRendu($page->getBlocs()),
            'edition' => $edition,
            'avec_contenu' => $this->schema->contientContenu($page->getBlocs()),
        ];
    }
}
