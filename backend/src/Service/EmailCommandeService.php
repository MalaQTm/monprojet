<?php

namespace App\Service;

use App\Entity\Commande;
use App\Entity\Paiement;
use App\Entity\Utilisateur;
use App\Exception\OperationRefuseeException;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * E-mails échangés entre TechnoPlus et le fournisseur, chacun envoyé depuis sa propre boîte Gmail :
 *  - fournisseur → administrateur : accusé de réception d'un paiement (transport « fournisseur », MAILER_DSN_FOURNISSEUR) ;
 *  - administrateur → fournisseur : relance d'une commande en retard (transport « admin », MAILER_DSN).
 * Les e-mails partent immédiatement (sans file d'attente) pour que toute erreur soit visible tout de suite.
 */
class EmailCommandeService
{
    public const TRANSPORT_ADMIN = 'admin';
    public const TRANSPORT_FOURNISSEUR = 'fournisseur';

    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly LoggerInterface $logger,
        #[Autowire('%env(MAILER_DSN)%')] private readonly string $dsnAdmin,
        #[Autowire('%env(MAILER_DSN_FOURNISSEUR)%')] private readonly string $dsnFournisseur,
        #[Autowire('%env(TECHNOPLUS_ADMIN_EMAIL)%')] private readonly string $adminEmail,
        #[Autowire('%env(TECHNOPLUS_SUPPLIER_EMAIL)%')] private readonly string $fournisseurEmail,
        #[Autowire('%kernel.environment%')] private readonly string $environnement,
    ) {
    }

    /**
     * Le fournisseur confirme à l'administrateur la réception d'un paiement.
     * Ne bloque jamais le paiement : renvoie un avertissement si l'e-mail n'a pas pu partir, sinon null.
     */
    public function confirmerPaiementAuAdministrateur(Commande $commande, Paiement $paiement): ?string
    {
        if (!$this->estConfigure(self::TRANSPORT_FOURNISSEUR)) {
            return 'L’e-mail du fournisseur n’a pas été envoyé : la boîte Gmail du fournisseur n’est pas configurée (MAILER_DSN_FOURNISSEUR dans backend/.env.local).';
        }

        $nomFournisseur = $commande->getFournisseur()?->getNomEntreprise() ?? 'Votre fournisseur';
        $reste = $commande->getResteAPayer();
        $facture = $commande->getFacture();
        $details = [
            'Commande' => $commande->getReference(),
            'Facture' => $facture?->getNumeroFacture() ?? '—',
            'Montant reçu' => self::montant((float) $paiement->getMontant()),
            'Mode de paiement' => $paiement->getModeLibelle(),
            'Date du paiement' => $paiement->getDatePaiement()?->format('d/m/Y') ?? '—',
            'Référence de l’opération' => $paiement->getReferenceOperation() ?: '—',
            'Reste à payer' => self::montant($reste),
        ];

        $email = $this->email(
            self::TRANSPORT_FOURNISSEUR,
            new Address($this->fournisseurEmail, $nomFournisseur),
            $this->adminEmail,
            sprintf('Paiement reçu — commande %s', $commande->getReference()),
            'Accusé de réception de paiement',
            [
                'Bonjour,',
                sprintf('Nous accusons bonne réception de votre paiement de %s pour la commande %s.', self::montant((float) $paiement->getMontant()), $commande->getReference()),
                $reste < 0.01
                    ? 'La facture est désormais entièrement réglée. Merci pour votre confiance.'
                    : sprintf('Il reste %s à régler sur cette facture.', self::montant($reste)),
            ],
            $details,
            sprintf("Cordialement,\nService commercial — %s", $nomFournisseur),
        );

        try {
            $this->mailer->send($email);

            return null;
        } catch (TransportExceptionInterface $e) {
            $this->logger->error('E-mail de paiement non envoyé : {erreur}', ['erreur' => $e->getMessage(), 'commande' => $commande->getReference()]);

            return 'Le paiement est enregistré, mais l’e-mail du fournisseur n’a pas pu être envoyé : '.self::expliquer($e);
        }
    }

    /**
     * L'administrateur demande au fournisseur l'état d'une commande en retard.
     *
     * @throws OperationRefuseeException si l'e-mail ne peut pas être envoyé (message affiché à l'administrateur)
     */
    public function relancerFournisseur(Commande $commande, ?Utilisateur $auteur = null, ?string $message = null): void
    {
        if (!$this->estConfigure(self::TRANSPORT_ADMIN)) {
            throw new OperationRefuseeException('La relance n’a pas été envoyée : la boîte Gmail de l’administrateur n’est pas configurée (MAILER_DSN dans backend/.env.local).');
        }
        $livraison = $commande->getLivraison();
        $datePrevue = $livraison?->getDatePrevue();
        $aujourdhui = new \DateTimeImmutable('today');
        $enRetard = $datePrevue !== null && $datePrevue->setTime(0, 0) < $aujourdhui;

        $nomFournisseur = $commande->getFournisseur()?->getNomEntreprise() ?? 'votre entreprise';
        $articles = [];
        foreach ($commande->getLignes() as $ligne) {
            $articles[] = sprintf('%d × %s', $ligne->getQuantite(), $ligne->getProduit()?->getNom() ?? 'Produit');
        }
        $details = [
            'Commande' => $commande->getReference(),
            'Date de commande' => $commande->getDateCommande()?->format('d/m/Y') ?? '—',
            'Statut' => $commande->getStatutLibelle(),
            'Livraison prévue' => $datePrevue?->format('d/m/Y') ?? 'non communiquée',
        ];

        if ($enRetard) {
            // Commande en retard : relance avec le nombre de jours de retard.
            $joursRetard = (int) $datePrevue->setTime(0, 0)->diff($aujourdhui)->format('%a');
            $sujet = sprintf('Commande %s en retard — quel est son état ?', $commande->getReference());
            $titre = 'Relance de commande en retard';
            $paragraphes = [
                sprintf('Bonjour %s,', $nomFournisseur),
                sprintf(
                    'La livraison de notre commande %s était prévue le %s ; elle accuse aujourd’hui %d jour%s de retard.',
                    $commande->getReference(),
                    $datePrevue->format('d/m/Y'),
                    $joursRetard,
                    $joursRetard > 1 ? 's' : '',
                ),
                'Pouvez-vous nous indiquer l’état actuel de cette commande et une nouvelle date de livraison estimée ? Il suffit de répondre à cet e-mail.',
            ];
            $details['Retard'] = sprintf('%d jour%s', $joursRetard, $joursRetard > 1 ? 's' : '');
        } else {
            // Commande en cours, pas (encore) en retard : simple demande de suivi.
            $sujet = sprintf('Commande %s — suivi de la commande', $commande->getReference());
            $titre = 'Suivi de commande';
            $paragraphes = [
                sprintf('Bonjour %s,', $nomFournisseur),
                sprintf('Nous revenons vers vous au sujet de notre commande %s.', $commande->getReference()),
                $datePrevue === null
                    ? 'Pouvez-vous nous indiquer l’état actuel de cette commande et une date de livraison estimée ? Il suffit de répondre à cet e-mail.'
                    : 'Pouvez-vous nous confirmer l’état actuel de cette commande et la date de livraison prévue ? Il suffit de répondre à cet e-mail.',
            ];
        }
        $details['Articles'] = implode(', ', $articles) ?: '—';

        // Message rédigé par l'administrateur : il remplace le texte standard (la salutation est conservée).
        if ($message !== null && trim($message) !== '') {
            $paragraphes = [$paragraphes[0], ...preg_split('/\R{2,}/u', trim($message))];
        }

        $email = $this->email(
            self::TRANSPORT_ADMIN,
            new Address($this->adminEmail, 'TechnoPlus — Administration'),
            $this->fournisseurEmail,
            $sujet,
            $titre,
            $paragraphes,
            $details,
            sprintf("Cordialement,\n%s\nTechnoPlus — Casablanca", $auteur?->getNom() ?? 'L’administration'),
        );
        $email->cc($this->adminEmail); // copie à l'administrateur

        try {
            $this->mailer->send($email);
        } catch (TransportExceptionInterface $e) {
            $this->logger->error('Relance non envoyée : {erreur}', ['erreur' => $e->getMessage(), 'commande' => $commande->getReference()]);

            throw new OperationRefuseeException('La relance n’a pas pu être envoyée : '.self::expliquer($e), previous: $e);
        }
    }

    /** E-mail de test (commande app:email:tester) pour vérifier la configuration d'une boîte Gmail. */
    public function envoyerTest(string $transport): string
    {
        if (!$this->estConfigure($transport)) {
            throw new OperationRefuseeException(sprintf('Boîte « %s » non configurée (%s dans backend/.env.local).', $transport, $transport === self::TRANSPORT_ADMIN ? 'MAILER_DSN' : 'MAILER_DSN_FOURNISSEUR'));
        }
        [$de, $a] = $transport === self::TRANSPORT_ADMIN
            ? [$this->adminEmail, $this->fournisseurEmail]
            : [$this->fournisseurEmail, $this->adminEmail];

        try {
            $this->mailer->send($this->email($transport, new Address($de, 'TechnoPlus'), $a, 'Test d’envoi TechnoPlus', 'Test de configuration', [
                'Bonjour,',
                sprintf('Cet e-mail confirme que la boîte %s peut envoyer des messages depuis l’application TechnoPlus.', $de),
            ], ['Envoyé le' => (new \DateTimeImmutable())->format('d/m/Y à H:i')], 'TechnoPlus'));
        } catch (TransportExceptionInterface $e) {
            throw new OperationRefuseeException(self::expliquer($e), previous: $e);
        }

        return sprintf('%s → %s', $de, $a);
    }

    public function estConfigure(string $transport): bool
    {
        if ($this->environnement === 'test') {
            return true; // en test, les e-mails sont capturés par Symfony (null://) et vérifiés par PHPUnit
        }
        $dsn = $transport === self::TRANSPORT_ADMIN ? $this->dsnAdmin : $this->dsnFournisseur;

        return $dsn !== '' && !str_starts_with($dsn, 'null://');
    }

    /**
     * @param string[]              $paragraphes
     * @param array<string, string> $details
     */
    private function email(string $transport, Address $de, string $a, string $sujet, string $titre, array $paragraphes, array $details, string $signature): Email
    {
        $texte = implode("\n\n", $paragraphes)."\n\n";
        foreach ($details as $libelle => $valeur) {
            $texte .= sprintf("- %s : %s\n", $libelle, $valeur);
        }
        $texte .= "\n".$signature."\n";

        $e = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $lignes = '';
        foreach ($details as $libelle => $valeur) {
            $lignes .= sprintf('<tr><td style="padding:6px 12px;color:#64748b;white-space:nowrap">%s</td><td style="padding:6px 12px;font-weight:600;color:#0f172a">%s</td></tr>', $e($libelle), $e($valeur));
        }
        $html = sprintf(
            '<div style="font-family:Segoe UI,Arial,sans-serif;background:#f1f5f9;padding:24px">'
            .'<div style="max-width:560px;margin:auto;background:#fff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0">'
            .'<div style="background:#0b1540;color:#fdf0d5;padding:18px 24px;font-size:18px;font-weight:700">TechnoPlus · %s</div>'
            .'<div style="padding:24px;color:#0f172a;font-size:15px;line-height:1.55">%s'
            .'<table style="width:100%%;border-collapse:collapse;background:#f8fafc;border-radius:8px;margin:18px 0">%s</table>'
            .'<p style="margin:0;white-space:pre-line">%s</p></div></div></div>',
            $e($titre),
            implode('', array_map(static fn (string $p): string => '<p style="margin:0 0 12px">'.$e($p).'</p>', $paragraphes)),
            $lignes,
            $e($signature),
        );

        $email = (new Email())
            ->from($de)
            ->to($a)
            ->replyTo($de->getAddress())
            ->subject($sujet)
            ->text($texte)
            ->html($html);
        $email->getHeaders()->addTextHeader('X-Transport', $transport);

        return $email;
    }

    private static function montant(float $montant): string
    {
        return number_format($montant, 2, ',', ' ').' DH';
    }

    private static function expliquer(TransportExceptionInterface $e): string
    {
        $message = $e->getMessage();
        if (str_contains($message, '535') || str_contains($message, '534') || stripos($message, 'Username and Password not accepted') !== false) {
            return 'Gmail refuse l’identifiant ou le mot de passe. Utilisez un « mot de passe d’application » Gmail (16 lettres), pas le mot de passe habituel du compte.';
        }
        if (stripos($message, 'Connection could not be established') !== false || stripos($message, 'timed out') !== false) {
            return 'impossible de joindre smtp.gmail.com (connexion Internet ou pare-feu).';
        }

        return $message;
    }
}
