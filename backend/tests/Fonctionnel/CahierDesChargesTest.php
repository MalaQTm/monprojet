<?php

namespace App\Tests\Fonctionnel;

use App\Entity\Categorie;
use App\Entity\Produit;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Tests et critères de validation — section 12 du cahier des charges,
 * et tests de sécurité prévus — section 10.1.4.
 */
class CahierDesChargesTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
    }

    // ---------------------------------------------------------------- Authentification

    public function testAccesPageProtegeeSansConnexionRedirigeVersConnexion(): void
    {
        $this->client->request('GET', '/produits');
        self::assertResponseRedirects('/connexion');
    }

    public function testConnexionAvecCompteValide(): void
    {
        $this->seConnecterParFormulaire('gestionnaire@technoplus.ma', 'Gestion@2026');
        self::assertResponseRedirects();
        $this->client->followRedirect();
        $this->client->followRedirect();
        self::assertRouteSame('app_tableau_de_bord');
        self::assertSelectorTextContains('h1', 'Tableau de bord');
    }

    public function testConnexionAvecMotDePasseIncorrectEstRefusee(): void
    {
        $this->seConnecterParFormulaire('gestionnaire@technoplus.ma', 'mauvais-mot-de-passe');
        self::assertResponseRedirects('/connexion');
        $this->client->followRedirect();
        self::assertSelectorExists('.alert-danger');
        self::assertNull(static::getContainer()->get('security.token_storage')->getToken()?->getUser());
    }

    public function testInjectionSqlDansLeFormulaireDeConnexionEstSansEffet(): void
    {
        $this->seConnecterParFormulaire("' OR '1'='1", "' OR '1'='1");
        self::assertResponseRedirects('/connexion');
        $this->client->followRedirect();
        self::assertSelectorExists('.alert-danger');
    }

    public function testCompteDesactiveNePeutPasSeConnecter(): void
    {
        $u = $this->utilisateur('stock@technoplus.ma');
        $u->setActif(false);
        $this->em->flush();

        $this->seConnecterParFormulaire('stock@technoplus.ma', 'Gestion@2026');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-danger', 'désactivé');

        $u->setActif(true);
        $this->em->flush();
    }

    public function testMotDePasseJamaisStockeEnClair(): void
    {
        $hashes = $this->em->getConnection()->fetchFirstColumn('SELECT mot_de_passe FROM utilisateur');
        self::assertNotEmpty($hashes);
        foreach ($hashes as $hash) {
            self::assertNotContains($hash, ['Admin@2026', 'Gestion@2026', 'Fournisseur@2026']);
            self::assertTrue(password_get_info($hash)['algo'] !== null, 'Le mot de passe doit être un hachage PHP valide.');
        }
    }

    // ---------------------------------------------------------------- Contrôle d'accès (RG15)

    public function testGestionnaireNePeutPasAccederALaGestionDesUtilisateurs(): void
    {
        $this->client->loginUser($this->utilisateur('gestionnaire@technoplus.ma'));
        $this->client->request('GET', '/utilisateurs');
        self::assertResponseStatusCodeSame(403);
    }

    public function testFournisseurNePeutPasAccederAuStock(): void
    {
        $this->client->loginUser($this->utilisateur('fournisseur@marocinfo.ma'));
        foreach (['/produits', '/mouvements/sortie', '/tableau-de-bord', '/utilisateurs'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseStatusCodeSame(403, $url);
        }
    }

    public function testGestionnaireNePeutPasAccederALEspaceFournisseur(): void
    {
        $this->client->loginUser($this->utilisateur('gestionnaire@technoplus.ma'));
        $this->client->request('GET', '/espace-fournisseur');
        self::assertResponseStatusCodeSame(403);
    }

    public function testFournisseurNeVoitPasLesCommandesDUnAutreFournisseur(): void
    {
        $autre = $this->em->getConnection()->fetchOne(
            "SELECT c.id_commande FROM commande c JOIN fournisseur f ON f.id_fournisseur = c.id_fournisseur WHERE f.nom_entreprise <> 'Maroc Informatique SARL' LIMIT 1"
        );
        $this->client->loginUser($this->utilisateur('fournisseur@marocinfo.ma'));
        $this->client->request('GET', '/espace-fournisseur/commandes/'.$autre);
        self::assertResponseStatusCodeSame(404);
    }

    // ---------------------------------------------------------------- Produits et catégories

    public function testAjouterUnProduitAvecUneReferenceDejaUtiliseeEstRefuse(): void
    {
        $this->client->loginUser($this->utilisateur('gestionnaire@technoplus.ma'));
        $crawler = $this->client->request('GET', '/produits/nouveau');
        $form = $crawler->selectButton('Enregistrer le produit')->form([
            'produit[reference]' => 'PC-HP-450G9',
            'produit[nom]' => 'Doublon de test',
            'produit[categorie]' => (string) $this->categorie()->getId(),
            'produit[prixAchat]' => '100',
            'produit[prixVente]' => '150',
            'produit[quantite]' => '5',
            'produit[seuilAlerte]' => '2',
        ]);
        $this->client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.invalid-feedback', 'déjà utilisée');
        self::assertSame(1, $this->em->getRepository(Produit::class)->count(['reference' => 'PC-HP-450G9']));
    }

    public function testModifierUnProduit(): void
    {
        $produit = $this->creerProduit('TEST-MODIF', 10, 2);
        $this->client->loginUser($this->utilisateur('gestionnaire@technoplus.ma'));
        $crawler = $this->client->request('GET', '/produits/'.$produit->getId().'/modifier');
        $this->client->submit($crawler->selectButton('Enregistrer les modifications')->form([
            'produit[nom]' => 'Nom modifié par le test',
            'produit[prixVente]' => '199.90',
        ]));

        self::assertResponseRedirects('/produits/'.$produit->getId());
        $this->em->clear();
        $produit = $this->em->getRepository(Produit::class)->find($produit->getId());
        self::assertSame('Nom modifié par le test', $produit->getNom());
        self::assertSame('199.90', $produit->getPrixVente());
        self::assertSame(10, $produit->getQuantite(), 'La quantité ne se modifie pas par le formulaire produit.');
    }

    public function testSupprimerUneCategorieLieeAUnProduitEstRefuse(): void
    {
        $categorie = $this->categorie();
        $this->client->loginUser($this->utilisateur('gestionnaire@technoplus.ma'));
        $crawler = $this->client->request('GET', '/categories');
        $jeton = $crawler->filter(sprintf('form[action="/categories/%d/supprimer"] input[name=_token]', $categorie->getId()));
        // Le bouton est désactivé dans l'interface : on force la requête pour vérifier le contrôle côté serveur.
        $this->client->request('POST', '/categories/'.$categorie->getId().'/supprimer', [
            '_token' => $jeton->count() ? $jeton->attr('value') : $this->jetonCsrf('supprimer-categorie-'.$categorie->getId()),
        ]);
        $this->client->followRedirect();

        self::assertSelectorTextContains('.alert-danger', 'Suppression refusée');
        self::assertNotNull($this->em->getRepository(Categorie::class)->find($categorie->getId()));
    }

    public function testProduitLieAUnMouvementEstDesactiveAuLieuDEtreSupprime(): void
    {
        $produit = $this->creerProduit('TEST-RG13', 5, 1);
        $this->client->loginUser($this->utilisateur('gestionnaire@technoplus.ma'));
        $this->enregistrerMouvement('entree', $produit, 1);
        $crawler = $this->client->request('GET', '/produits/'.$produit->getId());
        $this->client->submit($crawler->filter(sprintf('form[action="/produits/%d/supprimer"]', $produit->getId()))->form());

        $this->em->clear();
        $produit = $this->em->getRepository(Produit::class)->find($produit->getId());
        self::assertNotNull($produit, 'RG13 : le produit ne doit pas être supprimé physiquement.');
        self::assertFalse($produit->isActif());
    }

    // ---------------------------------------------------------------- Mouvements de stock

    public function testScenarioEntreesSortiesDuCahierDesCharges(): void
    {
        $produit = $this->creerProduit('TEST-SCENARIO', 12, 17);
        $this->client->loginUser($this->utilisateur('gestionnaire@technoplus.ma'));

        // Entrée de 8 unités sur un stock de 12 → 20
        $this->enregistrerMouvement('entree', $produit, 8);
        self::assertSame(20, $this->stockDe($produit));

        // Sortie de 3 unités sur un stock de 20 → 17
        $this->enregistrerMouvement('sortie', $produit, 3);
        self::assertSame(17, $this->stockDe($produit));

        // Sortie supérieure au stock (25) → refusée, stock inchangé
        $this->enregistrerMouvement('sortie', $produit, 25);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.alert-danger', 'dépasse le stock disponible');
        self::assertSame(17, $this->stockDe($produit));

        // Quantité nulle ou négative → refusée (RG12)
        $this->enregistrerMouvement('sortie', $produit, -2);
        self::assertResponseStatusCodeSame(422);
        self::assertSame(17, $this->stockDe($produit));

        // Seuil atteint (17 ≤ 17) → le produit apparaît dans les alertes
        $this->client->request('GET', '/alertes');
        self::assertSelectorTextContains('table', 'TEST-SCENARIO');

        // L'historique affiche les mouvements validés avec l'utilisateur
        $this->client->request('GET', '/mouvements?produit='.$produit->getId());
        self::assertSame(2, $this->client->getCrawler()->filter('tbody tr')->count());
        self::assertSelectorTextContains('tbody', 'Salma Bennani');

        $mouvements = $this->em->getConnection()->fetchAllAssociative('SELECT type_mouvement, quantite, stock_avant, stock_apres FROM mouvement WHERE id_produit = ? ORDER BY id_mouvement', [$produit->getId()]);
        self::assertSame([
            ['type_mouvement' => 'entree', 'quantite' => 8, 'stock_avant' => 12, 'stock_apres' => 20],
            ['type_mouvement' => 'sortie', 'quantite' => 3, 'stock_avant' => 20, 'stock_apres' => 17],
        ], array_map(fn ($m) => array_map(fn ($v) => is_numeric($v) ? (int) $v : $v, $m), $mouvements));
    }

    // ---------------------------------------------------------------- Pages et export

    public function testToutesLesPagesDuGestionnaireEtDeLAdministrateurRepondent(): void
    {
        $this->client->loginUser($this->utilisateur('admin@technoplus.ma'));
        $conn = $this->em->getConnection();
        $idProduit = $conn->fetchOne('SELECT MIN(id_produit) FROM produit');
        $idFournisseur = $conn->fetchOne('SELECT MIN(id_fournisseur) FROM fournisseur');
        $idCategorie = $conn->fetchOne('SELECT MIN(id_categorie) FROM categorie');
        $idUtilisateur = $conn->fetchOne('SELECT MIN(id_utilisateur) FROM utilisateur');

        foreach ($conn->fetchFirstColumn('SELECT id_commande FROM commande') as $idCommande) {
            $this->client->request('GET', '/commandes/'.$idCommande);
            self::assertResponseIsSuccessful('/commandes/'.$idCommande);
        }
        foreach ([
            '/tableau-de-bord', '/alertes', '/produits', '/produits?etat=tous&tri=quantite&ordre=DESC', '/produits?q=HP',
            '/produits/nouveau', '/produits/'.$idProduit, '/produits/'.$idProduit.'/modifier',
            '/categories', '/categories/nouvelle', '/categories/'.$idCategorie.'/modifier',
            '/fournisseurs', '/fournisseurs/nouveau', '/fournisseurs/'.$idFournisseur, '/fournisseurs/'.$idFournisseur.'/modifier',
            '/mouvements', '/mouvements?type=sortie&debut=2020-01-01&fin=2030-12-31', '/mouvements/entree', '/mouvements/sortie',
            '/commandes', '/commandes?statut=livree', '/commandes/nouvelle', '/rapports',
            '/utilisateurs', '/utilisateurs/nouveau', '/utilisateurs/'.$idUtilisateur.'/modifier',
            '/profil', '/notifications',
        ] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
        }
    }

    public function testToutesLesPagesDeLEspaceFournisseurRepondent(): void
    {
        $this->client->loginUser($this->utilisateur('fournisseur@marocinfo.ma'));
        $this->client->request('GET', '/');
        self::assertResponseRedirects('/espace-fournisseur');

        $ids = $this->em->getConnection()->fetchFirstColumn(
            "SELECT c.id_commande FROM commande c JOIN fournisseur f ON f.id_fournisseur = c.id_fournisseur WHERE f.nom_entreprise = 'Maroc Informatique SARL'"
        );
        foreach (array_merge(['/espace-fournisseur', '/espace-fournisseur/commandes', '/espace-fournisseur/factures', '/espace-fournisseur/paiements', '/espace-fournisseur/profil', '/notifications'],
            array_map(fn ($id) => '/espace-fournisseur/commandes/'.$id, $ids)) as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
        }
    }

    public function testCycleDeCommandeFournisseurJusquALaReception(): void
    {
        $conn = $this->em->getConnection();
        $idCommande = $conn->fetchOne("SELECT c.id_commande FROM commande c JOIN fournisseur f ON f.id_fournisseur = c.id_fournisseur WHERE f.nom_entreprise = 'Maroc Informatique SARL' AND c.statut = 'en_attente' LIMIT 1");
        $ligne = $conn->fetchAssociative('SELECT id_produit, quantite FROM ligne_commande WHERE id_commande = ?', [$idCommande]);
        $stockAvant = (int) $conn->fetchOne('SELECT quantite FROM produit WHERE id_produit = ?', [$ligne['id_produit']]);

        // Le fournisseur confirme puis expédie
        $this->client->loginUser($this->utilisateur('fournisseur@marocinfo.ma'));
        $crawler = $this->client->request('GET', '/espace-fournisseur/commandes/'.$idCommande);
        $this->client->submit($crawler->selectButton('Confirmer la commande')->form());
        $crawler = $this->client->followRedirect();
        $this->client->submit($crawler->selectButton('Confirmer l\'expédition')->form());
        $this->client->followRedirect();
        self::assertSame('expediee', $conn->fetchOne('SELECT statut FROM commande WHERE id_commande = ?', [$idCommande]));

        // TechnoPlus réceptionne : le stock augmente et la facture est générée
        $this->client->loginUser($this->utilisateur('gestionnaire@technoplus.ma'));
        $crawler = $this->client->request('GET', '/commandes/'.$idCommande);
        $this->client->submit($crawler->selectButton('Réceptionner la livraison')->form());
        $this->client->followRedirect();

        self::assertSame('livree', $conn->fetchOne('SELECT statut FROM commande WHERE id_commande = ?', [$idCommande]));
        self::assertSame($stockAvant + (int) $ligne['quantite'], (int) $conn->fetchOne('SELECT quantite FROM produit WHERE id_produit = ?', [$ligne['id_produit']]));
        self::assertSame(1, (int) $conn->fetchOne('SELECT COUNT(*) FROM facture WHERE id_commande = ?', [$idCommande]));
    }

    public function testExportExcelDesRapports(): void
    {
        $this->client->loginUser($this->utilisateur('gestionnaire@technoplus.ma'));
        foreach (['etat_stock', 'mouvements', 'alertes'] as $type) {
            $crawler = $this->client->request('GET', '/rapports');
            $form = $crawler->selectButton('Exporter Excel')->form();
            $form['rapport[type]']->select($type);
            $this->client->submit($form);

            self::assertResponseIsSuccessful();
            self::assertResponseHeaderSame('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            self::assertStringContainsString('.xlsx', (string) $this->client->getResponse()->headers->get('content-disposition'));
        }
        self::assertGreaterThanOrEqual(3, (int) $this->em->getConnection()->fetchOne('SELECT COUNT(*) FROM historique_export'));
    }

    // ---------------------------------------------------------------- Outils

    private function seConnecterParFormulaire(string $email, string $motDePasse): void
    {
        $crawler = $this->client->request('GET', '/connexion');
        $this->client->submit($crawler->selectButton('Se connecter')->form([
            'email' => $email,
            'mot_de_passe' => $motDePasse,
        ]));
    }

    private function enregistrerMouvement(string $type, Produit $produit, int $quantite): void
    {
        $crawler = $this->client->request('GET', '/mouvements/'.$type);
        $form = $crawler->filter('form[data-formulaire-mouvement]')->form();
        $form['mouvement_stock[produit]'] = (string) $produit->getId();
        $form['mouvement_stock[quantite]'] = (string) $quantite;
        $form['mouvement_stock[motif]'] = $type === 'entree' ? 'Réception fournisseur' : 'Vente';
        $this->client->submit($form);
    }

    private function stockDe(Produit $produit): int
    {
        return (int) $this->em->getConnection()->fetchOne('SELECT quantite FROM produit WHERE id_produit = ?', [$produit->getId()]);
    }

    private function creerProduit(string $reference, int $quantite, int $seuil): Produit
    {
        $produit = (new Produit())
            ->setReference($reference.'-'.substr(uniqid(), -5))
            ->setNom('Produit de test '.$reference)
            ->setCategorie($this->categorie())
            ->setPrixAchat('100.00')->setPrixVente('150.00')
            ->setQuantite($quantite)->setSeuilAlerte($seuil);
        $this->em->persist($produit);
        $this->em->flush();

        return $produit;
    }

    private function categorie(): Categorie
    {
        return $this->em->getRepository(Categorie::class)->findOneBy(['nom' => 'Périphériques']);
    }

    private function utilisateur(string $email): Utilisateur
    {
        return $this->em->getRepository(Utilisateur::class)->findOneBy(['email' => $email]);
    }

    private function jetonCsrf(string $intention): string
    {
        // Génère un jeton dans la session du client de test.
        $crawler = $this->client->request('GET', '/notifications');
        unset($crawler);
        $session = $this->client->getRequest()->getSession();
        $gestionnaire = static::getContainer()->get('security.csrf.token_manager');
        $requestStack = static::getContainer()->get('request_stack');
        $requete = $this->client->getRequest();
        $requete->setSession($session);
        $requestStack->push($requete);
        $jeton = $gestionnaire->getToken($intention)->getValue();
        $session->save();
        $requestStack->pop();

        return $jeton;
    }
}
