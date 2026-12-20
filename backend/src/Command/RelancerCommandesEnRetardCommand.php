<?php

namespace App\Command;

use App\Service\CommandeService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:commandes:relancer-en-retard',
    description: 'Envoie une relance automatique unique pour chaque commande fournisseur en retard.',
)]
class RelancerCommandesEnRetardCommand extends Command
{
    public function __construct(private readonly CommandeService $commandes)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        [$nombre, $erreurs] = $this->commandes->relancerAutomatiquementEnRetard();
        $output->writeln(sprintf('%d relance(s) envoyée(s) par e-mail.', $nombre));
        foreach ($erreurs as $erreur) {
            $output->writeln('<error>'.$erreur.'</error>');
        }

        return $erreurs === [] ? Command::SUCCESS : Command::FAILURE;
    }
}
