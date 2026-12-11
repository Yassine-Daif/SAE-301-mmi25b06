<?php

namespace App\Command;

use App\Repository\UtilisateurRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Appelée par le script de démarrage Docker (docker/php/entrypoint.sh) :
 * charge les données de démo seulement si la base n'a encore aucun compte.
 * Ainsi un redémarrage du conteneur n'efface jamais les données saisies en local.
 */
#[AsCommand(name: 'app:fixtures-si-vide', description: 'Charge les fixtures si la base est vide')]
final class FixturesSiVideCommand
{
    public function __construct(private readonly UtilisateurRepository $utilisateurs)
    {
    }

    public function __invoke(OutputInterface $output, Command $command): int
    {
        if ($this->utilisateurs->count([]) > 0) {
            $output->writeln('[chouzy] base déjà remplie, fixtures non rechargées.');

            return Command::SUCCESS;
        }

        $application = $command->getApplication();
        if (!$application?->has('doctrine:fixtures:load')) {
            $output->writeln('[chouzy] fixtures indisponibles (environnement de production).');

            return Command::SUCCESS;
        }

        $output->writeln('[chouzy] base vide : chargement des données de démo…');
        $fixtures = new ArrayInput(['command' => 'doctrine:fixtures:load', '--append' => true]);
        $fixtures->setInteractive(false);

        return $application->doRun($fixtures, $output);
    }
}
