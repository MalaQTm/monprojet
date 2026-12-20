<?php

namespace App\Form;

use App\Service\RapportExcelService;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

class RapportType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('type', ChoiceType::class, [
                'label' => 'Type de rapport',
                'choices' => array_flip(RapportExcelService::TYPES),
                'expanded' => true,
                'data' => 'etat_stock',
                'constraints' => [new Assert\NotBlank(), new Assert\Choice(choices: array_keys(RapportExcelService::TYPES))],
            ])
            ->add('dateDebut', DateType::class, [
                'label' => 'Date de début',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'required' => false,
                'data' => new \DateTimeImmutable('first day of this month'),
            ])
            ->add('dateFin', DateType::class, [
                'label' => 'Date de fin',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'required' => false,
                'data' => new \DateTimeImmutable('today'),
                'constraints' => [
                    new Assert\Callback(function (?\DateTimeImmutable $fin, ExecutionContextInterface $context): void {
                        $debut = $context->getRoot()->get('dateDebut')->getData();
                        if ($debut && $fin && $fin < $debut) {
                            $context->buildViolation('La date de fin doit être postérieure à la date de début.')->addViolation();
                        }
                    }),
                ],
            ]);
    }
}
