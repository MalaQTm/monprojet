<?php

namespace App\Tests\Unitaire;

use App\Entity\Commande;
use App\Entity\Facture;
use App\Entity\Fournisseur;
use App\Entity\Paiement;
use App\Exception\OperationRefuseeException;
use App\Repository\CommandeRepository;
use App\Repository\FactureRepository;
use App\Service\CommandeEmailService;
use App\Service\CommandeService;
use App\Service\NotificationService;
use App\Service\StockService;
use App\Service\TransactionService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class CommandeServicePaiementTest extends TestCase
{
    public function testLaConfirmationEmailPartSeulementQuandLeSoldeEstEntierementRegle(): void
    {
        $email = $this->createMock(CommandeEmailService::class);
        $email->expects(self::once())->method('envoyerConfirmationPaiement');
        $service = $this->creerService($email);
        [$commande, $facture] = $this->creerCommandeFacturee();

        $paiement = (new Paiement())->setMontant('120.00');
        $service->enregistrerPaiement($commande, $paiement);

        self::assertSame(Facture::STATUT_PAYEE, $facture->getStatut());
    }

    public function testUnPaiementPartielNEnvoiePasDeConfirmationDePaiementComplet(): void
    {
        $email = $this->createMock(CommandeEmailService::class);
        $email->expects(self::never())->method('envoyerConfirmationPaiement');
        $service = $this->creerService($email);
        [$commande, $facture] = $this->creerCommandeFacturee();

        $paiement = (new Paiement())->setMontant('50.00');
        $service->enregistrerPaiement($commande, $paiement);

        self::assertSame(Facture::STATUT_PARTIELLE, $facture->getStatut());
    }

    private function creerService(CommandeEmailService $emails): CommandeService
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('persist');
        $notifications = $this->createMock(NotificationService::class);
        $notifications->expects(self::once())->method('notifierFournisseur');
        $transaction = $this->createMock(TransactionService::class);
        $transaction->method('executer')->willReturnCallback(static fn (callable $action) => $action());

        return new CommandeService(
            $entityManager,
            $this->createMock(CommandeRepository::class),
            $this->createMock(FactureRepository::class),
            $this->createMock(StockService::class),
            $notifications,
            $transaction,
            $emails,
        );
    }

    /** @return array{Commande, Facture} */
    private function creerCommandeFacturee(): array
    {
        $facture = (new Facture())->setNumeroFacture('FAC-TEST');
        $facture->calculerMontants(100.00);
        $commande = (new Commande())
            ->setReference('CMD-TEST')
            ->setFournisseur((new Fournisseur())->setNomEntreprise('Fournisseur Test'))
            ->setStatut(Commande::STATUT_LIVREE);
        $commande->getFactures()->add($facture);

        return [$commande, $facture];
    }
}
