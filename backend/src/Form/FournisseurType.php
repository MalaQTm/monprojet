<?php

namespace App\Form;

use App\Entity\Fournisseur;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class FournisseurType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nomEntreprise', TextType::class, [
                'label' => "Nom de l'entreprise",
                'disabled' => $options['espace_fournisseur'],
                'attr' => ['placeholder' => 'Ex. : Maroc Informatique SARL', 'maxlength' => 150],
            ])
            ->add('nomContact', TextType::class, [
                'label' => 'Nom du contact',
                'attr' => ['placeholder' => 'Prénom Nom', 'maxlength' => 100],
            ])
            ->add('telephone', TelType::class, [
                'label' => 'Téléphone',
                'attr' => ['placeholder' => '0522 00 00 00', 'pattern' => '\+?[0-9 .\-]{8,20}'],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Adresse e-mail',
                'attr' => ['placeholder' => 'contact@fournisseur.ma'],
            ])
            ->add('adresse', TextareaType::class, [
                'label' => 'Adresse',
                'required' => false,
                'attr' => ['rows' => 3, 'maxlength' => 500, 'placeholder' => 'Rue, quartier, ville'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Fournisseur::class,
            'espace_fournisseur' => false,
        ]);
        $resolver->setAllowedTypes('espace_fournisseur', 'bool');
    }
}
