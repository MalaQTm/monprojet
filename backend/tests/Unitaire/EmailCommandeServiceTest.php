<?php

namespace App\Tests\Unitaire;

use App\Entity\Commande;
use App\Entity\Facture;
use App\Entity\Fournisseur;
use App\Entity\Livraison;
use App\Entity\Paiement;
use App\Exception\OperationRefuseeException;
use App\Service\EmailCommandeService;
use Doctrine\Common\Collections\ArrayCollection;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class EmailCommandeServiceTest extends TestCase
{
    public function testLeFournisseurConfirmeLePaiementALAdministrateur(): void
    {
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::once())
            ->method('send')
            ->with(self::callback(static function (Email $email): bool {
                self::assertSame('fournisseurtechno@gmail.com', $email->getFrom()[0]->getAddress());
                self::assertSame('Fournisseur Exemple', $email->getFrom()[0]->getName());
                self::assertSame('technoplusadmin@gmail.com', $email->getTo()[0]->getAddress());
                self::assertSame('fournisseur', $email->getHeaders()->get('X-Transport')?->getBodyAsString());
                self::assertStringContainsString('Paiement reçu', $email->getSubject());
                self::assertStringContainsString('Il reste 50,00 DH', $email->getTextBody());
                self::assertStringContainsString('FAC-2026-0001', (string) $email->getHtmlBody());

                return true;
            }));

        $avertissement = $this->service($mailer)->confirmerPaiementAuAdministrateur($this->commande(), $this->paiement());
        self::assertNull($avertissement);
    }

    public function testLAdministrateurRelanceLeFournisseur(): void
    {
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::once())
            ->method('send')
            ->with(self::callback(static function (Email $email): bool {
                self::assertSame('technoplusadmin@gmail.com', $email->getFrom()[0]->getAddress());
                self::assertSame('fournisseurtechno@gmail.com', $email->getTo()[0]->getAddress());
                self::assertSame('admin', $email->getHeaders()->get('X-Transport')?->getBodyAsString());
                self::assertStringContainsString('CMD-2026-0001', $email->getSubject());
                self::assertStringContainsString('2 jours de retard', $email->getTextBody());
                self::assertStringContainsString('état actuel', $email->getTextBody());

                return true;
            }));

        $this->service($mailer)->relancerFournisseur($this->commande(new \DateTimeImmutable('-2 days')));
    }

    public function testLAdministrateurContacteLeFournisseurDUneCommandeSansRetard(): void
    {
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::once())
            ->method('send')
            ->with(self::callback(static function (Email $email): bool {
                self::assertSame('fournisseurtechno@gmail.com', $email->getTo()[0]->getAddress());
                self::assertStringContainsString('suivi', $email->getSubject());
                self::assertStringNotContainsString('retard', $email->getTextBody());
                self::assertStringContainsString('non communiquée', $email->getTextBody());

                return true;
            }));

        $commande = $this->createMock(Commande::class);
        $commande->method('getReference')->willReturn('CMD-2026-0005');
        $commande->method('getFournisseur')->willReturn((new Fournisseur())->setNomEntreprise('Fournisseur Exemple'));
        $commande->method('getLignes')->willReturn(new ArrayCollection());
        $commande->method('getLivraison')->willReturn(new Livraison());

        $this->service($mailer)->relancerFournisseur($commande);
    }

    public function testLeMessageDeLAdministrateurEstEnvoyeAvecCopie(): void
    {
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::once())
            ->method('send')
            ->with(self::callback(static function (Email $email): bool {
                self::assertSame('fournisseurtechno@gmail.com', $email->getTo()[0]->getAddress());
                self::assertSame('technoplusadmin@gmail.com', $email->getCc()[0]->getAddress());
                self::assertStringContainsString('Merci de livrer avant vendredi.', $email->getTextBody());
                self::assertStringNotContainsString('Pouvez-vous nous indiquer', $email->getTextBody());

                return true;
            }));

        $this->service($mailer)->relancerFournisseur($this->commande(new \DateTimeImmutable('-2 days')), null, 'Merci de livrer avant vendredi.');
    }

    public function testUnPaiementNEstJamaisBloqueParUneErreurGmail(): void
    {
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->method('send')->willThrowException(new TransportException('Expected response code "235" but got code "535", with message "535-5.7.8 Username and Password not accepted."'));

        $avertissement = $this->service($mailer)->confirmerPaiementAuAdministrateur($this->commande(), $this->paiement());
        self::assertStringContainsString('mot de passe d’application', (string) $avertissement);
    }

    public function testBoiteNonConfigureeHorsDesTests(): void
    {
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::never())->method('send');
        $service = $this->service($mailer, 'dev');

        self::assertStringContainsString('MAILER_DSN_FOURNISSEUR', (string) $service->confirmerPaiementAuAdministrateur($this->commande(), $this->paiement()));
        $this->expectException(OperationRefuseeException::class);
        $service->relancerFournisseur($this->commande(new \DateTimeImmutable('-2 days')));
    }

    private function service(MailerInterface $mailer, string $environnement = 'test'): EmailCommandeService
    {
        return new EmailCommandeService($mailer, new NullLogger(), 'null://null', 'null://null', 'technoplusadmin@gmail.com', 'fournisseurtechno@gmail.com', $environnement);
    }

    private function commande(?\DateTimeImmutable $datePrevue = null): Commande
    {
        $commande = $this->createMock(Commande::class);
        $commande->method('getReference')->willReturn('CMD-2026-0001');
        $commande->method('getFournisseur')->willReturn((new Fournisseur())->setNomEntreprise('Fournisseur Exemple'));
        $commande->method('getFacture')->willReturn((new Facture())->setNumeroFacture('FAC-2026-0001'));
        $commande->method('getResteAPayer')->willReturn(50.0);
        $commande->method('getLignes')->willReturn(new ArrayCollection());
        $commande->method('getLivraison')->willReturn((new Livraison())->setDatePrevue($datePrevue ?? new \DateTimeImmutable('today')));

        return $commande;
    }

    private function paiement(): Paiement
    {
        return (new Paiement())
            ->setMontant('25.00')
            ->setModePaiement('virement')
            ->setDatePaiement(new \DateTimeImmutable('2026-12-20'));
    }
}
