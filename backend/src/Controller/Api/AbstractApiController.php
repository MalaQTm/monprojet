<?php

namespace App\Controller\Api;

use App\Api\Normaliseur;
use App\Entity\Utilisateur;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Base des contrôleurs de l'API JSON.
 *
 * Les données reçues sont validées côté serveur avec les formulaires Symfony (types, longueurs,
 * contraintes de l'entité) : le JSON est « soumis » au formulaire comme le serait une saisie HTML.
 */
abstract class AbstractApiController extends AbstractController
{
    public static function getSubscribedServices(): array
    {
        return parent::getSubscribedServices() + [Normaliseur::class => Normaliseur::class];
    }

    protected function normaliseur(): Normaliseur
    {
        return $this->container->get(Normaliseur::class);
    }

    protected function getUtilisateur(): Utilisateur
    {
        $utilisateur = $this->getUser();
        if (!$utilisateur instanceof Utilisateur) {
            throw new AccessDeniedException();
        }

        return $utilisateur;
    }

    /**
     * Corps JSON de la requête.
     *
     * @return array<string, mixed>
     */
    protected function donnees(Request $request): array
    {
        $contenu = trim($request->getContent());
        if ($contenu === '') {
            return [];
        }
        try {
            $donnees = json_decode($contenu, true, 32, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new BadRequestHttpException('Le corps de la requête n\'est pas un JSON valide.');
        }
        if (!is_array($donnees)) {
            throw new BadRequestHttpException('Le corps de la requête doit être un objet JSON.');
        }

        return $donnees;
    }

    /**
     * Crée le formulaire de validation et lui soumet les données JSON.
     *
     * @param array<string, mixed> $donnees
     * @param array<string, mixed> $options
     */
    protected function soumettre(string $type, mixed $objet, array $donnees, array $options = [], bool $effacerManquants = true): FormInterface
    {
        $formulaire = $this->createForm($type, $objet, $options + ['allow_extra_fields' => true]);
        $formulaire->submit($donnees, $effacerManquants);

        return $formulaire;
    }

    /**
     * Erreurs de validation (422) : un message par champ, identifié par son chemin (ex. « lignes.0.quantite »).
     */
    protected function erreursFormulaire(FormInterface $formulaire, string $message = 'Le formulaire contient des erreurs. Corrigez les champs signalés.'): JsonResponse
    {
        $erreurs = [];
        foreach ($formulaire->getErrors(true) as $erreur) {
            if (!$erreur instanceof FormError) {
                continue;
            }
            $chemin = [];
            for ($champ = $erreur->getOrigin(); $champ !== null && $champ->getParent() !== null; $champ = $champ->getParent()) {
                array_unshift($chemin, $champ->getName());
            }
            $cle = implode('.', $chemin);
            $erreurs[$cle] ??= $erreur->getMessage();
        }

        return $this->json(['message' => $message, 'erreurs' => $erreurs], Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    /**
     * @param array<string, mixed> $donnees
     */
    protected function succes(?string $message = null, array $donnees = [], int $statut = Response::HTTP_OK): JsonResponse
    {
        return $this->json(($message !== null ? ['message' => $message] : []) + $donnees, $statut);
    }

    protected function refus(string $message, int $statut = Response::HTTP_UNPROCESSABLE_ENTITY): JsonResponse
    {
        return $this->json(['message' => $message], $statut);
    }

    protected function entierPositif(mixed $valeur, int $defaut = 1): int
    {
        $n = filter_var($valeur, \FILTER_VALIDATE_INT);

        return $n !== false && $n > 0 ? $n : $defaut;
    }

    protected function dateDepuisRequete(mixed $valeur): ?\DateTimeImmutable
    {
        if (!is_string($valeur) || $valeur === '') {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);

        return $date ?: null;
    }

    protected function texte(mixed $valeur, int $max = 255): ?string
    {
        if (!is_scalar($valeur)) {
            return null;
        }
        $texte = mb_substr(trim((string) $valeur), 0, $max);

        return $texte === '' ? null : $texte;
    }
}
