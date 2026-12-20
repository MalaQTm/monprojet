<?php

namespace App\Twig;

use App\Entity\Utilisateur;
use App\Repository\NotificationRepository;
use App\Repository\ProduitRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

class AppExtension extends AbstractExtension
{
    /** @var array<string, mixed> */
    private array $cache = [];

    public function __construct(
        private readonly Security $security,
        private readonly NotificationRepository $notifications,
        private readonly ProduitRepository $produits,
    ) {
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('dh', fn ($montant) => number_format((float) $montant, 2, ',', ' ').' DH'),
            new TwigFilter('entier', fn ($n) => number_format((int) $n, 0, ',', ' ')),
            new TwigFilter('tronquer', fn (?string $texte, int $longueur = 80) => mb_strlen((string) $texte) > $longueur ? rtrim(mb_substr((string) $texte, 0, $longueur - 1)).'…' : (string) $texte),
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('notifications_non_lues', $this->notificationsNonLues(...)),
            new TwigFunction('notifications_recentes', $this->notificationsRecentes(...)),
            new TwigFunction('nombre_alertes', $this->nombreAlertes(...)),
        ];
    }

    public function notificationsNonLues(): int
    {
        $utilisateur = $this->security->getUser();
        if (!$utilisateur instanceof Utilisateur) {
            return 0;
        }

        return $this->cache['non_lues'] ??= $this->notifications->countNonLues($utilisateur);
    }

    public function notificationsRecentes(): array
    {
        $utilisateur = $this->security->getUser();
        if (!$utilisateur instanceof Utilisateur) {
            return [];
        }

        return $this->cache['recentes'] ??= $this->notifications->findDernieres($utilisateur, 6);
    }

    public function nombreAlertes(): int
    {
        if (!$this->security->isGranted('ROLE_GESTIONNAIRE')) {
            return 0;
        }

        return $this->cache['alertes'] ??= $this->produits->countEnAlerte();
    }
}
