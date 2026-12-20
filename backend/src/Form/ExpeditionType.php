<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Confirmation d'expédition par le fournisseur.
 */
class ExpeditionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('datePrevue', DateType::class, [
                'label' => 'Date de livraison prévue',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'data' => new \DateTimeImmutable('+2 days'),
                'attr' => ['min' => (new \DateTimeImmutable())->format('Y-m-d')],
                'constraints' => [
                    new Assert\NotNull(message: 'La date prévue est obligatoire.'),
                    new Assert\GreaterThanOrEqual(value: 'today', message: 'La date prévue ne peut pas être dans le passé.'),
                ],
            ])
            ->add('commentaire', TextareaType::class, [
                'label' => 'Commentaire (transporteur, n° de suivi…)',
                'required' => false,
                'attr' => ['rows' => 2, 'maxlength' => 500],
                'constraints' => [new Assert\Length(max: 500)],
            ]);
    }
}
