<?php

namespace App\Command;

use App\Entity\Fournisseur;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Ajoute les comptes fournisseur de démonstration qui manquent, sans toucher aux autres données :
 * chaque fournisseur peut alors se connecter et voir les commandes qui lui sont adressées.
 *
 * Usage : php bin/console app:comptes-fournisseurs
 */
#[AsCommand(name: 'app:comptes-fournisseurs', description: 'Crée les comptes fournisseur de démonstration manquants (sans effacer les données)')]
class ComptesFournisseursCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $utilisateurs = $this->em->getRepository(Utilisateur::class);
        $fournisseurs = $this->em->getRepository(Fournisseur::class);
        $lignes = [];

        foreach (DonneesDemoCommand::COMPTES as $email => [$nom, $role, $motDePasse, $entreprise]) {
            if ($entreprise === null) {
                continue;
            }
            $fournisseur = $fournisseurs->findOneBy(['nomEntreprise' => $entreprise]);
            if ($fournisseur === null) {
                $lignes[] = [$entreprise, $email, 'fournisseur introuvable : ignoré'];
                continue;
            }
            if ($utilisateurs->findOneBy(['email' => $email]) !== null) {
                $lignes[] = [$entreprise, $email, 'existe déjà'];
                continue;
            }
            $compte = (new Utilisateur())->setNom($nom)->setEmail($email)->setRole($role)->setFournisseur($fournisseur);
            $compte->setMotDePasse($this->hasher->hashPassword($compte, $motDePasse));
            $this->em->persist($compte);
            $lignes[] = [$entreprise, $email, 'créé'];
        }
        $this->em->flush();

        $io->table(['Fournisseur', 'E-mail du compte', 'Résultat'], $lignes);
        $io->success('Comptes fournisseur à jour. Mots de passe : voir le tableau « Comptes de démonstration » du README.');

        return Command::SUCCESS;
    }
}
