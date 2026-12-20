<?php

namespace App\Service;

use App\Entity\Commande;
use App\Entity\Utilisateur;
use App\Exception\EmailDeliveryException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class CommandeEmailService
{
    public function __construct(
        private readonly MailerInterface $mailer,
        #[Autowire('%env(MAILER_DSN)%')]
        private readonly string $mailerDsn,
        #[Autowire('%env(APP_MAIL_FROM)%')]
        private readonly string $expediteur,
        #[Autowire('%env(APP_ADMIN_EMAIL)%')]
        private readonly string $emailAdmin,
        #[Autowire('%env(APP_SUPPLIER_EMAIL)%')]
        private readonly string $emailFournisseur,
        #[Autowire('%kernel.environment%')]
        private readonly string $environment,
    ) {
    }

    public function envoyerConfirmationPaiement(Commande $commande): void
    {
        $facture = $commande->getFacture();
        $email = (new Email())
            ->from($this->expediteur)
            ->to($this->emailFournisseur)
            ->subject(sprintf('Paiement complet de la commande %s', $commande->getReference()))
            ->text(sprintf(
                "Bonjour,\n\nLe paiement de la commande %s auprès de %s est complet.\nFacture : %s\nMontant réglé : %s DH\n\nCordialement,\nTechnoPlus",
                $commande->getReference(),
                $commande->getFournisseur()?->getNomEntreprise() ?? 'votre entreprise',
                $facture?->getNumeroFacture() ?? '—',
                number_format($commande->getMontantPaye(), 2, ',', ' '),
            ));

        $this->envoyer($email);
    }

    public function envoyerRelanceFournisseur(Commande $commande, Utilisateur $auteur, string $message): void
    {
        $datePrevue = $commande->getLivraison()?->getDatePrevue();
        $email = (new Email())
            ->from($this->expediteur)
            ->to($this->emailFournisseur)
            ->cc($this->emailAdmin)
            ->subject(sprintf('Suivi de livraison en retard — commande %s', $commande->getReference()))
            ->text(sprintf(
                "Bonjour,\n\nLa livraison de la commande %s auprès de %s était prévue le %s.\n\n%s\n\nCordialement,\n%s\nTechnoPlus",
                $commande->getReference(),
                $commande->getFournisseur()?->getNomEntreprise() ?? 'votre entreprise',
                $datePrevue?->format('d/m/Y') ?? 'date non communiquée',
                $message,
                $auteur->getNom() ?? 'L’équipe TechnoPlus',
            ));

        $this->envoyer($email);
    }

    private function envoyer(Email $email): void
    {
        if ($this->environment !== 'test' && str_starts_with(strtolower($this->mailerDsn), 'null://')) {
            throw new EmailDeliveryException('Configurez MAILER_DSN dans backend/.env.local pour activer l’envoi réel.');
        }

        try {
            $this->mailer->send($email);
        } catch (TransportExceptionInterface $exception) {
            throw new EmailDeliveryException('Le serveur e-mail n’a pas accepté le message. Vérifiez la configuration SMTP.', 0, $exception);
        }
    }
}
