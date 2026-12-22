<?php

namespace App\Tests\Fonctionnel;

use App\Entity\Categorie;
use App\Entity\Fournisseur;
use App\Entity\Produit;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Tests de l'API JSON — critères de validation de la section 12 du cahier des charges
 * et tests de sécurité prévus à la section 10.1.4.
 */
class CahierDesChargesTest extends WebTestCase
{
    private const ORIGINE_FRONTEND = 'http://127.0.0.1:8080';

    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
    }

    // ---------------------------------------------------------------- Authentification

    public function testAccesSansConnexionRenvoie401(): void
    {
        $this->get('/api/produits');
        self::assertResponseStatusCodeSame(401);
        self::assertSame('non_connecte', $this->json()['code']);
    }

    public function testConnexionAvecCompteValide(): void
    {
        $this->seConnecter('gestionnaire@technoplus.ma', 'Gestion@2026');
        self::assertResponseIsSuccessful();
        self::assertSame('/tableau-de-bord', $this->json()['accueil']);
        self::assertSame('gestionnaire@technoplus.ma', $this->json()['utilisateur']['email']);

        $this->get('/api/moi');
        self::assertResponseIsSuccessful();
        self::assertSame('Salma Bennani', $this->json()['utilisateur']['nom']);
    }

    public function testChaqueCompteNeSeConnecteQueDansSonEspace(): void
    {
        foreach ([
            ['gestionnaire@technoplus.ma', 'Gestion@2026', 'gestionnaire', 200],
            ['gestionnaire@technoplus.ma', 'Gestion@2026', 'administrateur', 401],
            ['gestionnaire@technoplus.ma', 'Gestion@2026', 'fournisseur', 401],
            ['admin@technoplus.ma', 'Admin@2026', 'gestionnaire', 401],
            ['admin@technoplus.ma', 'Admin@2026', 'administrateur', 200],
            ['fournisseur@marocinfo.ma', 'Fournisseur@2026', 'gestionnaire', 401],
            ['fournisseur@marocinfo.ma', 'Fournisseur@2026', 'fournisseur', 200],
        ] as [$email, $motDePasse, $espace, $statut]) {
            $this->post('/api/connexion', ['email' => $email, 'mot_de_passe' => $motDePasse, 'espace' => $espace]);
            self::assertResponseStatusCodeSame($statut, "$email dans l'espace $espace");
            if ($statut === 401) {
                self::assertStringContainsString('espace', $this->json()['message']);
                $this->get('/api/moi');
                self::assertResponseStatusCodeSame(401, 'Aucune session ne doit être ouverte après un refus.');
            } else {
                $this->post('/api/deconnexion');
            }
        }

        // Le contrôle d'espace n'intervient qu'après le mot de passe : aucune information sur le compte.
        $this->post('/api/connexion', ['email' => 'admin@technoplus.ma', 'mot_de_passe' => 'faux', 'espace' => 'gestionnaire']);
        self::assertSame('Identifiants invalides.', $this->json()['message']);
    }

    public function testConnexionAvecMotDePasseIncorrectEstRefusee(): void
    {
        $this->seConnecter('gestionnaire@technoplus.ma', 'mauvais-mot-de-passe');
        self::assertResponseStatusCodeSame(401);
        self::assertSame('Identifiants invalides.', $this->json()['message']);

        $this->get('/api/moi');
        self::assertResponseStatusCodeSame(401);
    }

    public function testInjectionSqlDansLaConnexionEstSansEffet(): void
    {
        $this->seConnecter("' OR '1'='1", "' OR '1'='1");
        self::assertResponseStatusCodeSame(401);
    }

    public function testCompteDesactiveNePeutPasSeConnecter(): void
    {
        $u = $this->utilisateur('stock@technoplus.ma');
        $u->setActif(false);
        $this->em->flush();

        $this->seConnecter('stock@technoplus.ma', 'Gestion@2026');
        self::assertResponseStatusCodeSame(401);
        self::assertStringContainsString('désactivé', $this->json()['message']);

        $u->setActif(true);
        $this->em->flush();
    }

    public function testDeconnexion(): void
    {
        $this->seConnecter('gestionnaire@technoplus.ma', 'Gestion@2026');
        $this->post('/api/deconnexion');
        self::assertResponseIsSuccessful();
        $this->get('/api/moi');
        self::assertResponseStatusCodeSame(401);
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

    // ---------------------------------------------------------------- Protection des requêtes (CSRF, CORS)

    public function testRequeteSansEnTeteDeSecuriteEstRefusee(): void
    {
        $this->client->loginUser($this->utilisateur('gestionnaire@technoplus.ma'));
        $this->client->request('POST', '/api/categories', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode(['nom' => 'Pirate']));
        self::assertResponseStatusCodeSame(403);
        self::assertSame(0, $this->em->getRepository(Categorie::class)->count(['nom' => 'Pirate']));
    }

    public function testOrigineNonAutoriseeEstRefusee(): void
    {
        $this->client->loginUser($this->utilisateur('gestionnaire@technoplus.ma'));
        $this->post('/api/categories', ['nom' => 'Pirate'], ['HTTP_ORIGIN' => 'http://site-malveillant.test']);
        self::assertResponseStatusCodeSame(403);
        self::assertSame(0, $this->em->getRepository(Categorie::class)->count(['nom' => 'Pirate']));
    }

    public function testPreVerificationCorsDuFrontend(): void
    {
        $this->client->request('OPTIONS', '/api/produits', server: [
            'HTTP_ORIGIN' => self::ORIGINE_FRONTEND,
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'content-type, x-requested-with',
        ]);
        self::assertResponseStatusCodeSame(204);
        self::assertResponseHeaderSame('Access-Control-Allow-Origin', self::ORIGINE_FRONTEND);
        self::assertResponseHeaderSame('Access-Control-Allow-Credentials', 'true');
    }

    // ---------------------------------------------------------------- Contrôle d'accès (RG15)

    public function testGestionnaireNePeutPasAccederALaGestionDesUtilisateurs(): void
    {
        $this->client->loginUser($this->utilisateur('gestionnaire@technoplus.ma'));
        $this->get('/api/utilisateurs');
        self::assertResponseStatusCodeSame(403);
        self::assertSame('acces_refuse', $this->json()['code']);
    }

    public function testFournisseurNePeutPasAccederAuStock(): void
    {
        $this->client->loginUser($this->utilisateur('fournisseur@marocinfo.ma'));
        foreach (['/api/produits', '/api/mouvements', '/api/tableau-de-bord', '/api/utilisateurs', '/api/referentiels'] as $url) {
            $this->get($url);
            self::assertResponseStatusCodeSame(403, $url);
        }
        $this->post('/api/mouvements/sortie', ['produit' => 1, 'quantite' => 1, 'motif' => 'Vente']);
        self::assertResponseStatusCodeSame(403);
    }

    public function testGestionnaireNePeutPasAccederALEspaceFournisseur(): void
    {
        $this->client->loginUser($this->utilisateur('gestionnaire@technoplus.ma'));
        $this->get('/api/espace-fournisseur');
        self::assertResponseStatusCodeSame(403);
    }

    public function testFournisseurNeVoitPasLesCommandesDUnAutreFournisseur(): void
    {
        $autre = $this->em->getConnection()->fetchOne(
            "SELECT c.id_commande FROM commande c JOIN fournisseur f ON f.id_fournisseur = c.id_fournisseur WHERE f.nom_entreprise <> 'Maroc Informatique SARL' LIMIT 1"
        );
        $this->client->loginUser($this->utilisateur('fournisseur@marocinfo.ma'));
        $this->get('/api/espace-fournisseur/commandes/'.$autre);
        self::assertResponseStatusCodeSame(404);
        $this->post('/api/espace-fournisseur/commandes/'.$autre.'/confirmer');
        self::assertResponseStatusCodeSame(404);
    }

    // ---------------------------------------------------------------- Produits et catégories

    public function testAjouterUnProduitAvecUneReferenceDejaUtiliseeEstRefuse(): void
    {
        $this->client->loginUser($this->utilisateur('gestionnaire@technoplus.ma'));
        $this->post('/api/produits', [
            'reference' => 'PC-HP-450G9',
            'nom' => 'Doublon de test',
            'categorie' => $this->categorie()->getId(),
            'prixAchat' => '100',
            'prixVente' => '150',
            'quantite' => 5,
            'seuilAlerte' => 2,
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('déjà utilisée', $this->json()['erreurs']['reference']);
        self::assertSame(1, $this->em->getRepository(Produit::class)->count(['reference' => 'PC-HP-450G9']));
    }

    public function testAjouterPuisModifierUnProduit(): void
    {
        $this->client->loginUser($this->utilisateur('gestionnaire@technoplus.ma'));
        $donnees = [
            'reference' => 'TEST-API-'.strtoupper(substr(uniqid(), -5)),
            'nom' => 'Produit créé par le test',
            'categorie' => $this->categorie()->getId(),
            'prixAchat' => '100',
            'prixVente' => '150',
            'quantite' => 10,
            'seuilAlerte' => 2,
        ];
        $this->post('/api/produits', $donnees);
        self::assertResponseStatusCodeSame(201);
        $id = $this->json()['produit']['id'];

        $this->put('/api/produits/'.$id, ['nom' => 'Nom modifié par le test', 'prixVente' => '199.90', 'quantite' => 999] + $donnees);
        self::assertResponseIsSuccessful();

        $this->em->clear();
        $produit = $this->em->getRepository(Produit::class)->find($id);
        self::assertSame('Nom modifié par le test', $produit->getNom());
        self::assertSame('199.90', $produit->getPrixVente());
        self::assertSame(10, $produit->getQuantite(), 'La quantité ne se modifie que par un mouvement de stock.');
    }

    public function testSupprimerUneCategorieLieeAUnProduitEstRefuse(): void
    {
        $categorie = $this->categorie();
        $this->client->loginUser($this->utilisateur('gestionnaire@technoplus.ma'));
        $this->supprimer('/api/categories/'.$categorie->getId());

        self::assertResponseStatusCodeSame(409);
        self::assertStringContainsString('Suppression refusée', $this->json()['message']);
        self::assertNotNull($this->em->getRepository(Categorie::class)->find($categorie->getId()));
    }

    public function testProduitLieAUnMouvementEstDesactiveAuLieuDEtreSupprime(): void
    {
        $produit = $this->creerProduit('TEST-RG13', 5, 1);
        $this->client->loginUser($this->utilisateur('gestionnaire@technoplus.ma'));
        $this->mouvement('entree', $produit, 1);
        self::assertResponseStatusCodeSame(201);

        $this->supprimer('/api/produits/'.$produit->getId());
        self::assertResponseIsSuccessful();
        self::assertSame('desactive', $this->json()['resultat']);

        $this->em->clear();
        $produit = $this->em->getRepository(Produit::class)->find($produit->getId());
        self::assertNotNull($produit, 'RG13 : le produit ne doit pas être supprimé physiquement.');
        self::assertFalse($produit->isActif());
    }

    public function testElementInexistantRenvoie404(): void
    {
        $this->client->loginUser($this->utilisateur('gestionnaire@technoplus.ma'));
        $this->get('/api/produits/999999');
        self::assertResponseStatusCodeSame(404);
        self::assertSame('Élément introuvable.', $this->json()['message']);
    }

    // ---------------------------------------------------------------- Mouvements de stock

    public function testScenarioEntreesSortiesDuCahierDesCharges(): void
    {
        $produit = $this->creerProduit('TEST-SCENARIO', 12, 17);
        $this->client->loginUser($this->utilisateur('gestionnaire@technoplus.ma'));

        // Entrée de 8 unités sur un stock de 12 → 20
        $this->mouvement('entree', $produit, 8);
        self::assertResponseStatusCodeSame(201);
        self::assertSame(20, $this->json()['produit']['quantite']);
        self::assertSame(20, $this->stockDe($produit));

        // Sortie de 3 unités sur un stock de 20 → 17
        $this->mouvement('sortie', $produit, 3);
        self::assertResponseStatusCodeSame(201);
        self::assertSame(17, $this->stockDe($produit));

        // Sortie supérieure au stock (25) → refusée, stock inchangé
        $this->mouvement('sortie', $produit, 25);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('dépasse le stock disponible', $this->json()['message']);
        self::assertSame(17, $this->stockDe($produit));

        // Quantité nulle ou négative → refusée (RG12)
        foreach ([0, -2] as $quantite) {
            $this->mouvement('sortie', $produit, $quantite);
            self::assertResponseStatusCodeSame(422);
            self::assertArrayHasKey('quantite', $this->json()['erreurs']);
        }
        self::assertSame(17, $this->stockDe($produit));

        // Seuil atteint (17 ≤ 17) → le produit apparaît dans les alertes
        $this->get('/api/alertes');
        self::assertContains($produit->getId(), array_column($this->json()['elements'], 'id'));

        // RG09 : l'équipe stock (gestionnaires et administrateur) reçoit une notification « Stock faible »
        foreach (['gestionnaire@technoplus.ma', 'stock@technoplus.ma', 'admin@technoplus.ma'] as $email) {
            $this->client->loginUser($this->utilisateur($email));
            $this->get('/api/moi');
            $alerte = $this->json()['notifications'][0];
            self::assertSame('Stock faible', $alerte['titre'], $email);
            self::assertStringContainsString('TEST-SCENARIO', $alerte['message']);
            self::assertSame('/alertes', $alerte['lien']);
            self::assertGreaterThan(0, $this->json()['compteurs']['alertes']);
        }
        // Le fournisseur n'est pas concerné par les alertes de stock
        $this->client->loginUser($this->utilisateur('fournisseur@marocinfo.ma'));
        $this->get('/api/moi');
        self::assertNotContains('Stock faible', array_column($this->json()['notifications'], 'titre'));
        $this->client->loginUser($this->utilisateur('gestionnaire@technoplus.ma'));

        // L'historique contient les mouvements validés avec l'utilisateur
        $this->get('/api/mouvements', ['produit' => $produit->getId()]);
        $elements = $this->json()['elements'];
        self::assertCount(2, $elements);
        self::assertSame('Salma Bennani', $elements[0]['utilisateur']['nom']);

        $mouvements = $this->em->getConnection()->fetchAllAssociative('SELECT type_mouvement, quantite, stock_avant, stock_apres FROM mouvement WHERE id_produit = ? ORDER BY id_mouvement', [$produit->getId()]);
        self::assertSame([
            ['type_mouvement' => 'entree', 'quantite' => 8, 'stock_avant' => 12, 'stock_apres' => 20],
            ['type_mouvement' => 'sortie', 'quantite' => 3, 'stock_avant' => 20, 'stock_apres' => 17],
        ], array_map(fn ($m) => array_map(fn ($v) => is_numeric($v) ? (int) $v : $v, $m), $mouvements));
    }

    // ---------------------------------------------------------------- Lecture de toutes les ressources

    public function testToutesLesRessourcesDuGestionnaireEtDeLAdministrateurRepondent(): void
    {
        $this->client->loginUser($this->utilisateur('admin@technoplus.ma'));
        $conn = $this->em->getConnection();
        $idProduit = $conn->fetchOne('SELECT MIN(id_produit) FROM produit');
        $idFournisseur = $conn->fetchOne('SELECT MIN(id_fournisseur) FROM fournisseur');
        $idCategorie = $conn->fetchOne('SELECT MIN(id_categorie) FROM categorie');
        $idUtilisateur = $conn->fetchOne('SELECT MIN(id_utilisateur) FROM utilisateur');

        foreach ($conn->fetchFirstColumn('SELECT id_commande FROM commande') as $idCommande) {
            $this->get('/api/commandes/'.$idCommande);
            self::assertResponseIsSuccessful('/api/commandes/'.$idCommande);
            self::assertArrayHasKey('lignes', $this->json()['commande']);
        }
        foreach ([
            '/api', '/api/moi', '/api/tableau-de-bord', '/api/alertes', '/api/referentiels',
            '/api/produits', '/api/produits?etat=tous&tri=quantite&ordre=DESC', '/api/produits?q=HP', '/api/produits/'.$idProduit,
            '/api/categories', '/api/categories/'.$idCategorie,
            '/api/fournisseurs', '/api/fournisseurs/'.$idFournisseur,
            '/api/mouvements', '/api/mouvements?type=sortie&debut=2020-01-01&fin=2030-12-31',
            '/api/commandes', '/api/commandes?statut=livree', '/api/rapports',
            '/api/utilisateurs', '/api/utilisateurs/'.$idUtilisateur,
            '/api/profil', '/api/notifications',
        ] as $url) {
            $this->get($url);
            self::assertResponseIsSuccessful($url);
            self::assertResponseHeaderSame('Content-Type', 'application/json');
        }
    }

    public function testToutesLesRessourcesDeLEspaceFournisseurRepondent(): void
    {
        $this->client->loginUser($this->utilisateur('fournisseur@marocinfo.ma'));
        $this->get('/api/moi');
        self::assertSame('/espace-fournisseur', $this->json()['accueil']);

        $ids = $this->em->getConnection()->fetchFirstColumn(
            "SELECT c.id_commande FROM commande c JOIN fournisseur f ON f.id_fournisseur = c.id_fournisseur WHERE f.nom_entreprise = 'Maroc Informatique SARL'"
        );
        foreach (array_merge(['/api/espace-fournisseur', '/api/espace-fournisseur/commandes', '/api/espace-fournisseur/factures', '/api/espace-fournisseur/paiements', '/api/espace-fournisseur/profil', '/api/notifications'],
            array_map(fn ($id) => '/api/espace-fournisseur/commandes/'.$id, $ids)) as $url) {
            $this->get($url);
            self::assertResponseIsSuccessful($url);
        }
    }

    public function testCycleDeCommandeFournisseurJusquALaReception(): void
    {
        $conn = $this->em->getConnection();
        $idCommande = $conn->fetchOne("SELECT c.id_commande FROM commande c JOIN fournisseur f ON f.id_fournisseur = c.id_fournisseur WHERE f.nom_entreprise = 'Maroc Informatique SARL' AND c.statut = 'en_attente' LIMIT 1");
        $ligne = $conn->fetchAssociative('SELECT id_produit, quantite FROM ligne_commande WHERE id_commande = ?', [$idCommande]);
        $stockAvant = (int) $conn->fetchOne('SELECT quantite FROM produit WHERE id_produit = ?', [$ligne['id_produit']]);

        // TechnoPlus ne peut pas réceptionner une commande qui n'est pas expédiée
        $this->client->loginUser($this->utilisateur('gestionnaire@technoplus.ma'));
        $this->post('/api/commandes/'.$idCommande.'/receptionner');
        self::assertResponseStatusCodeSame(422);

        // Le fournisseur confirme puis expédie
        $this->client->loginUser($this->utilisateur('fournisseur@marocinfo.ma'));
        $this->post('/api/espace-fournisseur/commandes/'.$idCommande.'/confirmer');
        self::assertResponseIsSuccessful();
        $this->post('/api/espace-fournisseur/commandes/'.$idCommande.'/expedier', ['datePrevue' => (new \DateTimeImmutable('+2 days'))->format('Y-m-d'), 'commentaire' => 'Transporteur X']);
        self::assertResponseIsSuccessful();
        self::assertSame('expediee', $conn->fetchOne('SELECT statut FROM commande WHERE id_commande = ?', [$idCommande]));

        // TechnoPlus réceptionne : le stock augmente et la facture est générée
        $this->client->loginUser($this->utilisateur('gestionnaire@technoplus.ma'));
        $this->post('/api/commandes/'.$idCommande.'/receptionner');
        self::assertResponseIsSuccessful();

        self::assertSame('livree', $conn->fetchOne('SELECT statut FROM commande WHERE id_commande = ?', [$idCommande]));
        self::assertSame($stockAvant + (int) $ligne['quantite'], (int) $conn->fetchOne('SELECT quantite FROM produit WHERE id_produit = ?', [$ligne['id_produit']]));
        self::assertSame(1, (int) $conn->fetchOne('SELECT COUNT(*) FROM facture WHERE id_commande = ?', [$idCommande]));

        // Paiement : le fournisseur confirme la réception par e-mail à l'administrateur
        $reste = $this->json()['commande']['resteAPayer'];
        $this->post('/api/commandes/'.$idCommande.'/paiements', ['montant' => $reste, 'datePaiement' => (new \DateTimeImmutable())->format('Y-m-d'), 'modePaiement' => 'virement']);
        self::assertResponseStatusCodeSame(201);
        self::assertTrue($this->json()['emailEnvoye']);
        self::assertEmailCount(1);
        $email = self::getMailerMessage();
        self::assertEmailAddressContains($email, 'From', 'fournisseurtechno@gmail.com');
        self::assertEmailAddressContains($email, 'To', 'technoplusadmin@gmail.com');
        self::assertEmailTextBodyContains($email, 'entièrement réglée');
    }

    public function testUneCommandeDeLAdministrateurApparaitDansLesNotificationsDuFournisseur(): void
    {
        $conn = $this->em->getConnection();
        $idMaroc = (int) $conn->fetchOne("SELECT id_fournisseur FROM fournisseur WHERE nom_entreprise = 'Maroc Informatique SARL'");
        $idAtlas = (int) $conn->fetchOne("SELECT id_fournisseur FROM fournisseur WHERE nom_entreprise = 'Atlas Distribution IT'");
        $idProduit = (int) $conn->fetchOne('SELECT id_produit FROM produit WHERE statut = 1 LIMIT 1');
        $lignes = [['produit' => $idProduit, 'quantite' => 3, 'prixUnitaire' => '100.00']];

        $this->client->loginUser($this->utilisateur('admin@technoplus.ma'));
        $this->post('/api/commandes', ['fournisseur' => $idMaroc, 'lignes' => $lignes]);
        self::assertResponseStatusCodeSame(201);
        self::assertTrue($this->json()['fournisseurNotifie']);
        $reference = $this->json()['commande']['reference'];
        $idCommande = $this->json()['commande']['id'];

        // Le fournisseur voit la nouvelle commande, non lue, dans sa cloche
        $this->client->loginUser($this->utilisateur('fournisseur@marocinfo.ma'));
        $this->get('/api/moi');
        $notification = $this->json()['notifications'][0];
        self::assertSame('Nouvelle commande '.$reference, $notification['titre']);
        self::assertFalse($notification['lue']);
        self::assertSame('/espace-fournisseur/commandes/'.$idCommande, $notification['lien']);
        self::assertGreaterThan(0, $this->json()['compteurs']['notificationsNonLues']);

        // Chaque fournisseur a son compte : une commande chez Atlas arrive chez Atlas, et pas chez Maroc Informatique
        $this->client->loginUser($this->utilisateur('admin@technoplus.ma'));
        $this->post('/api/commandes', ['fournisseur' => $idAtlas, 'lignes' => $lignes]);
        self::assertResponseStatusCodeSame(201);
        self::assertTrue($this->json()['fournisseurNotifie']);
        $referenceAtlas = $this->json()['commande']['reference'];
        $this->client->loginUser($this->utilisateur('fournisseur@atlas-it.ma'));
        $this->get('/api/moi');
        self::assertSame('Nouvelle commande '.$referenceAtlas, $this->json()['notifications'][0]['titre']);
        $this->client->loginUser($this->utilisateur('fournisseur@marocinfo.ma'));
        $this->get('/api/moi');
        self::assertNotContains('Nouvelle commande '.$referenceAtlas, array_column($this->json()['notifications'], 'titre'));

        // Fournisseur sans compte : l'administrateur est averti que personne ne verra la commande
        $sansCompte = (new Fournisseur())->setNomEntreprise('Fournisseur Sans Compte')->setNomContact('Test')->setTelephone('0522 00 00 00')->setEmail('sans-compte@exemple.ma')->setAdresse('Casablanca');
        $this->em->persist($sansCompte);
        $this->em->flush();
        $this->client->loginUser($this->utilisateur('admin@technoplus.ma'));
        $this->post('/api/commandes', ['fournisseur' => $sansCompte->getId(), 'lignes' => $lignes]);
        self::assertResponseStatusCodeSame(201);
        self::assertFalse($this->json()['fournisseurNotifie']);
        self::assertStringContainsString('pas de compte actif', $this->json()['message']);
    }

    public function testLAdministrateurRelanceUnFournisseurEnRetardParEmail(): void
    {
        $conn = $this->em->getConnection();
        // Commande expédiée par Maroc Informatique dont la date de livraison prévue est dépassée de 3 jours
        $idCommande = $conn->fetchOne("SELECT c.id_commande FROM commande c JOIN fournisseur f ON f.id_fournisseur = c.id_fournisseur JOIN livraison l ON l.id_commande = c.id_commande WHERE f.nom_entreprise = 'Maroc Informatique SARL' AND c.statut = 'expediee' LIMIT 1");
        self::assertNotFalse($idCommande, 'Les données de démonstration doivent contenir une commande expédiée.');
        $conn->executeStatement('UPDATE livraison SET date_prevue = ? WHERE id_commande = ?', [(new \DateTimeImmutable('-3 days'))->format('Y-m-d'), $idCommande]);

        // Un gestionnaire ne peut pas relancer : c'est le rôle de l'administrateur
        $this->client->loginUser($this->utilisateur('gestionnaire@technoplus.ma'));
        $this->post('/api/commandes/'.$idCommande.'/relancer');
        self::assertResponseStatusCodeSame(403);

        $this->client->loginUser($this->utilisateur('admin@technoplus.ma'));
        $this->post('/api/commandes/'.$idCommande.'/relancer');
        self::assertResponseIsSuccessful();
        self::assertEmailCount(1);
        $email = self::getMailerMessage();
        self::assertEmailAddressContains($email, 'From', 'technoplusadmin@gmail.com');
        self::assertEmailAddressContains($email, 'To', 'fournisseurtechno@gmail.com');
        self::assertEmailTextBodyContains($email, '3 jours de retard');
        self::assertSame(1, (int) $conn->fetchOne("SELECT COUNT(*) FROM notification n JOIN utilisateur u ON u.id_utilisateur = n.id_utilisateur WHERE u.email = 'fournisseur@marocinfo.ma' AND n.titre LIKE 'Relance%'"));

        // Une commande qui n'est pas en retard ne peut pas être relancée
        $autre = $conn->fetchOne("SELECT id_commande FROM commande WHERE statut = 'livree' LIMIT 1");
        $this->post('/api/commandes/'.$autre.'/relancer');
        self::assertResponseStatusCodeSame(422);
    }

    public function testExportExcelDesRapports(): void
    {
        $this->client->loginUser($this->utilisateur('gestionnaire@technoplus.ma'));
        foreach (['etat_stock', 'mouvements', 'alertes'] as $type) {
            $this->post('/api/rapports/export', ['type' => $type, 'dateDebut' => '2020-01-01', 'dateFin' => (new \DateTimeImmutable())->format('Y-m-d')]);

            self::assertResponseIsSuccessful();
            self::assertResponseHeaderSame('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            self::assertStringContainsString('.xlsx', (string) $this->client->getResponse()->headers->get('content-disposition'));
        }
        self::assertGreaterThanOrEqual(3, (int) $this->em->getConnection()->fetchOne('SELECT COUNT(*) FROM historique_export'));
    }

    // ---------------------------------------------------------------- Outils

    private function seConnecter(string $email, string $motDePasse): void
    {
        $this->post('/api/connexion', ['email' => $email, 'mot_de_passe' => $motDePasse]);
    }

    private function get(string $url, array $parametres = []): void
    {
        $this->client->request('GET', $url, $parametres, server: ['HTTP_ACCEPT' => 'application/json']);
    }

    private function post(string $url, array $donnees = [], array $entetes = []): void
    {
        $this->envoyer('POST', $url, $donnees, $entetes);
    }

    private function put(string $url, array $donnees): void
    {
        $this->envoyer('PUT', $url, $donnees);
    }

    private function supprimer(string $url): void
    {
        $this->envoyer('DELETE', $url);
    }

    /** Requête comme celle du frontend : JSON + en-tête X-Requested-With. */
    private function envoyer(string $methode, string $url, array $donnees = [], array $entetes = []): void
    {
        $this->client->request($methode, $url, server: $entetes + [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ], content: json_encode($donnees));
    }

    private function json(): array
    {
        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }

    private function mouvement(string $type, Produit $produit, int $quantite): void
    {
        $this->post('/api/mouvements/'.$type, [
            'produit' => $produit->getId(),
            'quantite' => $quantite,
            'date' => (new \DateTimeImmutable())->format('Y-m-d'),
            'motif' => $type === 'entree' ? 'Réception fournisseur' : 'Vente',
        ]);
    }

    private function stockDe(Produit $produit): int
    {
        return (int) $this->em->getConnection()->fetchOne('SELECT quantite FROM produit WHERE id_produit = ?', [$produit->getId()]);
    }

    private function creerProduit(string $reference, int $quantite, int $seuil): Produit
    {
        $produit = (new Produit())
            ->setReference($reference.'-'.strtoupper(substr(uniqid(), -5)))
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
}
