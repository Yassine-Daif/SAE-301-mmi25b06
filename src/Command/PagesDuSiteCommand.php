<?php

namespace App\Command;

use App\Bibliotheque\PagesDuSite;
use App\Entity\Page;
use App\Repository\PageRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Crée dans le constructeur les pages vitrines du site (PagesDuSite), en brouillon.
 * Une page qui existe déjà n'est pas touchée, pour ne pas écraser les retouches de l'équipe.
 */
#[AsCommand(name: 'app:pages-du-site', description: 'Crée les pages vitrines dans le constructeur')]
final class PagesDuSiteCommand
{
    public function __construct(private readonly PageRepository $pages, private readonly EntityManagerInterface $em)
    {
    }

    public function __invoke(SymfonyStyle $io, #[Option('Publie les pages créées (elles remplacent alors les anciennes)')] bool $publier = false): int
    {
        foreach (PagesDuSite::pages() as $slug => $donnees) {
            if (null !== $this->pages->findOneBy(['slug' => $slug])) {
                $io->writeln("  déjà là : /pages/$slug");
                continue;
            }
            $this->em->persist((new Page())->setTitre($donnees['titre'])->setSlug($slug)->setUnivers($donnees['univers'])->setBlocs($donnees['blocs'])->setPubliee($publier));
            $io->writeln("  créée : /pages/$slug");
        }
        $this->em->flush();
        $io->success($publier ? 'Pages créées et publiées.' : 'Pages créées en brouillon : publiez-les dans le constructeur.');

        return 0;
    }
}
