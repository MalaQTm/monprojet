<?php

namespace App\Command;

use App\Exception\OperationRefuseeException;
use App\Service\EmailCommandeService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:email:tester',
    description: 'Envoie un e-mail de test depuis chaque boîte Gmail (administrateur et fournisseur) pour vérifier la configuration.',
)]
class TesterEmailCommand extends Command
{
    public function __construct(private readonly EmailCommandeService $emails)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $succes = true;
        foreach ([EmailCommandeService::TRANSPORT_ADMIN => 'MAILER_DSN', EmailCommandeService::TRANSPORT_FOURNISSEUR => 'MAILER_DSN_FOURNISSEUR'] as $transport => $variable) {
            try {
                $io->success(sprintf('Boîte %s (%s) : e-mail envoyé, %s.', $transport, $variable, $this->emails->envoyerTest($transport)));
            } catch (OperationRefuseeException $e) {
                $io->error(sprintf('Boîte %s (%s) : %s', $transport, $variable, $e->getMessage()));
                $succes = false;
            }
        }

        return $succes ? Command::SUCCESS : Command::FAILURE;
    }
}
