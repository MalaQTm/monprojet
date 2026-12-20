<?php

namespace App\Tests\Unitaire;

use App\Entity\Commande;
use App\Entity\Fournisseur;
use App\Entity\Utilisateur;
use App\Exception\EmailDeliveryException;
use App\Service\CommandeEmailService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;

class CommandeEmailServiceTest extends TestCase
{
    public function testLaConfirmationDePaiementEstEnvoyeeAuFournisseur(): void
    {
        $mailer = new EnregistreurMailer();
        $service = $this->creerService($mailer);
        $commande = (new Commande())
            ->setReference('CMD-2026-0001')
            ->setFournisseur((new Fournisseur())->setNomEntreprise('Fournisseur Test'));

        $service->envoyerConfirmationPaiement($commande);

        self::assertCount(1, $mailer->messages);
        self::assertSame('technoplusadmin@gmail.com', $mailer->messages[0]->getFrom()[0]->getAddress());
        self::assertSame('fournisseurtechno@gmail.com', $mailer->messages[0]->getTo()[0]->getAddress());
        self::assertSame('Paiement complet de la commande CMD-2026-0001', $mailer->messages[0]->getSubject());
        self::assertStringContainsString('Fournisseur Test', (string) $mailer->messages[0]->getTextBody());
    }

    public function testLaRelanceEstEnvoyeeAuFournisseurAvecUneCopieAAdmin(): void
    {
        $mailer = new EnregistreurMailer();
        $service = $this->creerService($mailer);
        $commande = (new Commande())
            ->setReference('CMD-2026-0002')
            ->setFournisseur((new Fournisseur())->setNomEntreprise('Fournisseur Test'));
        $auteur = (new Utilisateur())->setNom('Gestionnaire TechnoPlus');

        $service->envoyerRelanceFournisseur($commande, $auteur, 'Merci de nous indiquer le statut actuel.');

        self::assertCount(1, $mailer->messages);
        self::assertSame('fournisseurtechno@gmail.com', $mailer->messages[0]->getTo()[0]->getAddress());
        self::assertSame('technoplusadmin@gmail.com', $mailer->messages[0]->getCc()[0]->getAddress());
        self::assertStringContainsString('Merci de nous indiquer le statut actuel.', (string) $mailer->messages[0]->getTextBody());
        self::assertStringContainsString('Gestionnaire TechnoPlus', (string) $mailer->messages[0]->getTextBody());
    }

    public function testLeTransportNullNePretendPasAUnEnvoiReussi(): void
    {
        $mailer = new EnregistreurMailer();
        $service = new CommandeEmailService(
            $mailer,
            'null://null',
            'technoplusadmin@gmail.com',
            'technoplusadmin@gmail.com',
            'fournisseurtechno@gmail.com',
            'dev',
        );
        $commande = (new Commande())->setReference('CMD-2026-0003');

        try {
            $service->envoyerConfirmationPaiement($commande);
            self::fail('Un transport null ne doit pas être signalé comme un e-mail envoyé.');
        } catch (EmailDeliveryException $exception) {
            self::assertStringContainsString('MAILER_DSN', $exception->getMessage());
        }

        self::assertSame([], $mailer->messages);
    }

    private function creerService(EnregistreurMailer $mailer): CommandeEmailService
    {
        return new CommandeEmailService(
            $mailer,
            'smtp://localhost',
            'technoplusadmin@gmail.com',
            'technoplusadmin@gmail.com',
            'fournisseurtechno@gmail.com',
            'dev',
        );
    }
}

final class EnregistreurMailer implements MailerInterface
{
    /** @var list<Email> */
    public array $messages = [];

    public function send(RawMessage $message, ?Envelope $envelope = null): void
    {
        if (!$message instanceof Email) {
            throw new \LogicException('Expected an Email message.');
        }

        $this->messages[] = $message;
    }
}
