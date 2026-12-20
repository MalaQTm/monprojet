<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints as Assert;

class RelanceFournisseurType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('message', TextareaType::class, [
            'required' => true,
            'constraints' => [
                new Assert\NotBlank(message: 'Le message est obligatoire.'),
                new Assert\Length(min: 10, max: 2000, minMessage: 'Le message doit contenir au moins {{ limit }} caractères.', maxMessage: 'Le message ne peut pas dépasser {{ limit }} caractères.'),
            ],
        ]);
    }
}
