<?php

namespace App\Tests\Unitaire;

use App\Entity\Commande;
use App\Entity\Livraison;
use PHPUnit\Framework\TestCase;

class CommandeEnRetardTest extends TestCase
{
    public function testUneCommandeEstEnRetardSeulementApresLaDatePrevueEtSiElleNestPasCloturee(): void
    {
        $datePrevue = new \DateTimeImmutable('2026-12-19');
        $commande = (new Commande())
            ->setStatut(Commande::STATUT_EXPEDIEE)
            ->setLivraison((new Livraison())->setDatePrevue($datePrevue));

        self::assertFalse($commande->isEnRetard(new \DateTimeImmutable('2026-12-19')));
        self::assertTrue($commande->isEnRetard(new \DateTimeImmutable('2026-12-20')));

        $commande->setStatut(Commande::STATUT_LIVREE);
        self::assertFalse($commande->isEnRetard(new \DateTimeImmutable('2026-12-20')));

        $commande->setStatut(Commande::STATUT_ANNULEE);
        self::assertFalse($commande->isEnRetard(new \DateTimeImmutable('2026-12-20')));
    }

    public function testUneCommandeSansDatePrevueNestPasEnRetard(): void
    {
        $commande = (new Commande())->setStatut(Commande::STATUT_EXPEDIEE);

        self::assertFalse($commande->isEnRetard(new \DateTimeImmutable('2026-12-20')));
    }
}
