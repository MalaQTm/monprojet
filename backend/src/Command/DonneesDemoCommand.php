<?php

namespace App\Command;

use App\Entity\Categorie;
use App\Entity\Commande;
use App\Entity\Fournisseur;
use App\Entity\LigneCommande;
use App\Entity\Paiement;
use App\Entity\Produit;
use App\Entity\Utilisateur;
use App\Service\CommandeService;
use App\Service\StockService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Charge le jeu de données de démonstration (livrable « Jeu de données de démonstration »).
 *
 * Usage : php bin/console app:donnees-demo --purger
 */
#[AsCommand(name: 'app:donnees-demo', description: 'Charge le jeu de données de démonstration TechnoPlus')]
class DonneesDemoCommand extends Command
{
    /** Comptes de démonstration : e-mail => [nom, rôle, mot de passe, fournisseur rattaché]. */
    public const COMPTES = [
        'admin@technoplus.ma' => ['Youssef El Amrani', Utilisateur::ROLE_ADMINISTRATEUR, 'Admin@2026', null],
        'gestionnaire@technoplus.ma' => ['Salma Bennani', Utilisateur::ROLE_GESTIONNAIRE, 'Gestion@2026', null],
        'stock@technoplus.ma' => ['Karim Idrissi', Utilisateur::ROLE_GESTIONNAIRE, 'Gestion@2026', null],
        'fournisseur@marocinfo.ma' => ['Hicham Tazi', Utilisateur::ROLE_FOURNISSEUR, 'Fournisseur@2026', 'Maroc Informatique SARL'],
        'fournisseur@atlas-it.ma' => ['Nadia Chraibi', Utilisateur::ROLE_FOURNISSEUR, 'Fournisseur@2026', 'Atlas Distribution IT'],
        'fournisseur@sudbureautique.ma' => ['Omar Berrada', Utilisateur::ROLE_FOURNISSEUR, 'Fournisseur@2026', 'Sud Bureautique'],
        'fournisseur@globaltech.ma' => ['Leila Fassi', Utilisateur::ROLE_FOURNISSEUR, 'Fournisseur@2026', 'Global Tech Import'],
        'fournisseur@nordaccessoires.ma' => ['Rachid Alaoui', Utilisateur::ROLE_FOURNISSEUR, 'Fournisseur@2026', 'Nord Accessoires'],
    ];

    private const TABLES = [
        'historique_export', 'notification', 'paiement', 'facture', 'livraison', 'ligne_commande',
        'mouvement', 'commande', 'produit', 'utilisateur', 'categorie', 'fournisseur',
    ];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly StockService $stock,
        private readonly CommandeService $commandes,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('purger', null, InputOption::VALUE_NONE, 'Vide toutes les tables avant le chargement');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('TechnoPlus — chargement des données de démonstration');

        if ($this->em->getRepository(Utilisateur::class)->count([]) > 0) {
            if (!$input->getOption('purger')) {
                $io->error('La base contient déjà des données. Relancez avec --purger pour tout remplacer.');

                return Command::FAILURE;
            }
            if (!$io->confirm('Toutes les données actuelles seront supprimées. Continuer ?', !$input->isInteractive())) {
                return Command::SUCCESS;
            }
        }
        $this->purger();
        mt_srand(2026);

        // 1. Utilisateurs et fournisseurs
        $fournisseurs = $this->creerFournisseurs();
        $utilisateurs = [];
        foreach (self::COMPTES as $email => [$nom, $role, $motDePasse, $entreprise]) {
            $u = (new Utilisateur())->setNom($nom)->setEmail($email)->setRole($role);
            $u->setMotDePasse($this->hasher->hashPassword($u, $motDePasse));
            if ($entreprise !== null) {
                $u->setFournisseur($fournisseurs[$entreprise]);
            }
            $this->em->persist($u);
            $utilisateurs[$email] = $u;
        }
        $this->em->flush();
        $io->text(sprintf('✔ %d utilisateurs, %d fournisseurs', count($utilisateurs), count($fournisseurs)));

        // 2. Catégories et produits
        $categories = $this->creerCategories();
        $produits = $this->creerProduits($categories, $fournisseurs);
        $io->text(sprintf('✔ %d catégories, %d produits', count($categories), count($produits)));

        // 3. Historique des mouvements sur les 30 derniers jours
        $gestionnaires = [$utilisateurs['gestionnaire@technoplus.ma'], $utilisateurs['stock@technoplus.ma'], $utilisateurs['admin@technoplus.ma']];
        $nbMouvements = 0;
        for ($jour = 30; $jour >= 1; --$jour) {
            $date = new \DateTimeImmutable("-$jour days");
            foreach (array_rand($produits, mt_rand(2, 4)) as $cle) {
                $produit = $produits[$cle];
                $auteur = $gestionnaires[mt_rand(0, 2)];
                if (mt_rand(1, 100) <= 35) {
                    $this->stock->enregistrerEntree($produit, mt_rand(3, 15), $auteur, $produit->getFournisseur(), $date, 'Réception fournisseur', 'BL n° '.mt_rand(1000, 9999));
                } elseif ($produit->getQuantite() > $produit->getSeuilAlerte() + 2) {
                    $max = max(1, min(6, $produit->getQuantite() - $produit->getSeuilAlerte() - 1));
                    $this->stock->enregistrerSortie($produit, mt_rand(1, $max), $auteur, mt_rand(1, 100) <= 80 ? 'Vente' : 'Utilisation interne', $date);
                } else {
                    continue;
                }
                ++$nbMouvements;
            }
        }
        // Quelques produits volontairement en alerte / rupture pour la démonstration
        $this->stock->enregistrerSortie($produits['IMP-HP-M404'], $produits['IMP-HP-M404']->getQuantite(), $utilisateurs['gestionnaire@technoplus.ma'], 'Vente');
        if ($produits['ECR-DELL-P2422']->getQuantite() > 2) {
            $this->stock->enregistrerSortie($produits['ECR-DELL-P2422'], $produits['ECR-DELL-P2422']->getQuantite() - 2, $utilisateurs['gestionnaire@technoplus.ma'], 'Vente');
            ++$nbMouvements;
        }
        ++$nbMouvements;
        $io->text(sprintf('✔ %d mouvements de stock', $nbMouvements));

        // 4. Commandes fournisseurs à différents stades
        $this->creerCommandes($fournisseurs, $produits, $utilisateurs['gestionnaire@technoplus.ma']);
        $io->text('✔ 6 commandes fournisseurs (en attente, confirmée, expédiée, livrée, payée)');

        $io->success('Données de démonstration chargées.');
        $io->table(['E-mail', 'Rôle', 'Mot de passe'], array_map(
            static fn (string $email, array $c) => [$email, Utilisateur::ROLES[$c[1]], $c[2]],
            array_keys(self::COMPTES),
            self::COMPTES,
        ));

        return Command::SUCCESS;
    }

    private function purger(): void
    {
        $connexion = $this->em->getConnection();
        $connexion->executeStatement('SET FOREIGN_KEY_CHECKS = 0');
        foreach (self::TABLES as $table) {
            $connexion->executeStatement('TRUNCATE TABLE '.$table);
        }
        $connexion->executeStatement('SET FOREIGN_KEY_CHECKS = 1');
        $this->em->clear();
    }

    /** @return array<string, Fournisseur> */
    private function creerFournisseurs(): array
    {
        $donnees = [
            ['Maroc Informatique SARL', 'Hicham Tazi', '0522 45 67 89', 'commercial@marocinfo.ma', '45, boulevard Zerktouni, Casablanca'],
            ['Atlas Distribution IT', 'Nadia Chraibi', '0537 71 22 30', 'contact@atlas-it.ma', '12, avenue Hassan II, Rabat'],
            ['Sud Bureautique', 'Omar Berrada', '0528 84 10 55', 'ventes@sudbureautique.ma', 'Zone industrielle, Agadir'],
            ['Global Tech Import', 'Leila Fassi', '0539 32 18 76', 'import@globaltech.ma', 'Zone franche, Tanger'],
            ['Nord Accessoires', 'Rachid Alaoui', '0536 60 44 21', 'nord.accessoires@gmail.com', 'Boulevard Mohammed V, Oujda'],
        ];
        $resultat = [];
        foreach ($donnees as [$nom, $contact, $tel, $email, $adresse]) {
            $f = (new Fournisseur())->setNomEntreprise($nom)->setNomContact($contact)->setTelephone($tel)->setEmail($email)->setAdresse($adresse);
            $this->em->persist($f);
            $resultat[$nom] = $f;
        }
        $resultat['Nord Accessoires']->setActif(false);

        return $resultat;
    }

    /** @return array<string, Categorie> */
    private function creerCategories(): array
    {
        $donnees = [
            'Ordinateurs portables' => 'PC portables professionnels et grand public.',
            'Ordinateurs de bureau' => 'Unités centrales et mini-PC.',
            'Écrans' => 'Moniteurs LCD / LED de 22 à 32 pouces.',
            'Périphériques' => 'Claviers, souris, webcams et casques.',
            'Imprimantes' => 'Imprimantes laser, jet d\'encre et multifonctions.',
            'Stockage' => 'Disques durs, SSD et clés USB.',
            'Réseau' => 'Routeurs, switchs et points d\'accès Wi-Fi.',
            'Accessoires' => 'Câbles, sacoches, chargeurs et consommables.',
        ];
        $resultat = [];
        foreach ($donnees as $nom => $description) {
            $c = (new Categorie())->setNom($nom)->setDescription($description);
            $this->em->persist($c);
            $resultat[$nom] = $c;
        }

        return $resultat;
    }

    /**
     * @param array<string, Categorie> $categories
     * @param array<string, Fournisseur> $fournisseurs
     * @return array<string, Produit>
     */
    private function creerProduits(array $categories, array $fournisseurs): array
    {
        $mi = 'Maroc Informatique SARL';
        $at = 'Atlas Distribution IT';
        $sb = 'Sud Bureautique';
        $gt = 'Global Tech Import';
        $donnees = [
            // référence, nom, catégorie, fournisseur, prix achat, prix vente, quantité, seuil
            ['PC-HP-450G9', 'HP ProBook 450 G9 — i5 / 16 Go / 512 Go SSD', 'Ordinateurs portables', $mi, 6900, 8490, 14, 4],
            ['PC-DELL-LAT5440', 'Dell Latitude 5440 — i7 / 16 Go / 512 Go', 'Ordinateurs portables', $at, 9200, 11290, 9, 3],
            ['PC-LEN-TB14', 'Lenovo ThinkBook 14 G6 — Ryzen 5 / 8 Go', 'Ordinateurs portables', $gt, 5400, 6690, 18, 5],
            ['PC-ASUS-VB15', 'Asus VivoBook 15 — i3 / 8 Go / 256 Go', 'Ordinateurs portables', $gt, 3900, 4790, 22, 6],
            ['UC-HP-PRO400', 'HP Pro Tower 400 G9 — i5 / 8 Go', 'Ordinateurs de bureau', $mi, 5200, 6390, 10, 3],
            ['UC-DELL-OPT7010', 'Dell OptiPlex 7010 Micro — i5 / 16 Go', 'Ordinateurs de bureau', $at, 6100, 7490, 7, 3],
            ['ECR-DELL-P2422', 'Écran Dell P2422H 24" Full HD IPS', 'Écrans', $at, 1450, 1890, 20, 5],
            ['ECR-SAM-S27', 'Écran Samsung S27C 27" QHD', 'Écrans', $gt, 2100, 2690, 12, 4],
            ['ECR-LG-22MK', 'Écran LG 22MK400H 22" LED', 'Écrans', $mi, 890, 1190, 25, 6],
            ['CLV-LOG-K120', 'Clavier Logitech K120 filaire AZERTY', 'Périphériques', $mi, 75, 129, 60, 15],
            ['CLV-LOG-MK270', 'Pack clavier + souris Logitech MK270 sans fil', 'Périphériques', $mi, 210, 319, 35, 10],
            ['SOU-LOG-M185', 'Souris Logitech M185 sans fil', 'Périphériques', $mi, 95, 159, 50, 12],
            ['SOU-HP-X3000', 'Souris HP X3000 G2 sans fil', 'Périphériques', $sb, 80, 139, 40, 10],
            ['WEB-LOG-C920', 'Webcam Logitech C920 HD Pro', 'Périphériques', $gt, 520, 749, 15, 4],
            ['IMP-HP-M404', 'Imprimante HP LaserJet Pro M404dn', 'Imprimantes', $sb, 2300, 2890, 6, 2],
            ['IMP-EPS-L3250', 'Imprimante Epson EcoTank L3250 multifonction', 'Imprimantes', $sb, 1650, 2090, 9, 3],
            ['IMP-CAN-MF3010', 'Imprimante Canon i-SENSYS MF3010', 'Imprimantes', $sb, 1500, 1890, 8, 3],
            ['SSD-SAM-870-1T', 'SSD Samsung 870 EVO 1 To SATA', 'Stockage', $gt, 690, 949, 30, 8],
            ['HDD-WD-2T', 'Disque dur externe WD Elements 2 To', 'Stockage', $gt, 590, 799, 20, 5],
            ['USB-SAN-64', 'Clé USB SanDisk Ultra 64 Go', 'Stockage', $mi, 45, 89, 100, 25],
            ['RES-TPL-ARCHER', 'Routeur Wi-Fi TP-Link Archer C6', 'Réseau', $at, 320, 459, 16, 5],
            ['RES-TPL-SG108', 'Switch TP-Link TL-SG108 8 ports Gigabit', 'Réseau', $at, 230, 339, 14, 4],
            ['ACC-HDMI-2M', 'Câble HDMI 2.0 — 2 mètres', 'Accessoires', $mi, 25, 59, 80, 20],
            ['ACC-SAC-156', 'Sacoche pour ordinateur 15,6"', 'Accessoires', $sb, 120, 199, 25, 8],
            ['ACC-TON-HP59A', 'Toner HP 59A noir (M404)', 'Accessoires', $sb, 780, 990, 12, 4],
        ];

        $resultat = [];
        foreach ($donnees as [$ref, $nom, $cat, $four, $achat, $vente, $qte, $seuil]) {
            $p = (new Produit())
                ->setReference($ref)->setNom($nom)
                ->setDescription(null)
                ->setCategorie($categories[$cat])->setFournisseur($fournisseurs[$four])
                ->setPrixAchat(number_format($achat, 2, '.', ''))->setPrixVente(number_format($vente, 2, '.', ''))
                ->setQuantite($qte)->setSeuilAlerte($seuil);
            $this->em->persist($p);
            $resultat[$ref] = $p;
        }
        $this->em->flush();

        return $resultat;
    }

    /**
     * @param array<string, Fournisseur> $fournisseurs
     * @param array<string, Produit> $produits
     */
    private function creerCommandes(array $fournisseurs, array $produits, Utilisateur $auteur): void
    {
        $nouvelle = function (string $fournisseur, array $lignes) use ($fournisseurs, $produits, $auteur): Commande {
            $commande = (new Commande())->setFournisseur($fournisseurs[$fournisseur]);
            foreach ($lignes as $ref => $quantite) {
                $commande->addLigne((new LigneCommande())->setProduit($produits[$ref])->setQuantite($quantite)->setPrixUnitaire($produits[$ref]->getPrixAchat()));
            }
            $this->commandes->creer($commande, $auteur);

            return $commande;
        };

        // Livrée et entièrement payée
        $c1 = $nouvelle('Maroc Informatique SARL', ['CLV-LOG-K120' => 20, 'SOU-LOG-M185' => 20]);
        $this->commandes->confirmer($c1);
        $this->commandes->expedier($c1, new \DateTimeImmutable('today'), 'Transporteur CTM');
        $this->commandes->receptionner($c1, $auteur);
        $this->commandes->enregistrerPaiement($c1, (new Paiement())->setMontant((string) $c1->getResteAPayer())->setModePaiement('virement')->setReferenceOperation('VIR-2026-0412'), envoyerEmail: false);

        // Livrée, partiellement payée
        $c2 = $nouvelle('Sud Bureautique', ['IMP-EPS-L3250' => 4, 'ACC-TON-HP59A' => 6]);
        $this->commandes->confirmer($c2);
        $this->commandes->preparer($c2);
        $this->commandes->expedier($c2, new \DateTimeImmutable('today'), null);
        $this->commandes->receptionner($c2, $auteur);
        $this->commandes->enregistrerPaiement($c2, (new Paiement())->setMontant('5000.00')->setModePaiement('cheque')->setReferenceOperation('CHQ 0058213'), envoyerEmail: false);

        // Expédiée mais en retard (livraison prévue il y a 4 jours) : l'administrateur peut relancer le fournisseur
        $c3 = $nouvelle('Maroc Informatique SARL', ['PC-HP-450G9' => 5, 'ECR-LG-22MK' => 8, 'USB-SAN-64' => 50]);
        $this->commandes->confirmer($c3);
        $this->commandes->preparer($c3);
        $this->commandes->expedier($c3, new \DateTimeImmutable('today'), 'Livraison par nos soins, n° de suivi MI-55821');
        $c3->getLivraison()?->setDatePrevue(new \DateTimeImmutable('-4 days'));
        $this->em->flush();

        // Confirmée
        $c4 = $nouvelle('Maroc Informatique SARL', ['UC-HP-PRO400' => 3, 'CLV-LOG-MK270' => 10]);
        $this->commandes->confirmer($c4);

        // En attente (nouvelle commande)
        $nouvelle('Atlas Distribution IT', ['ECR-DELL-P2422' => 10, 'RES-TPL-ARCHER' => 6]);
        $nouvelle('Maroc Informatique SARL', ['SOU-LOG-M185' => 15]);
    }
}
