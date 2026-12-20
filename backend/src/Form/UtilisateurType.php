<?php

namespace App\Form;

use App\Entity\Fournisseur;
use App\Entity\Utilisateur;
use App\Repository\FournisseurRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class UtilisateurType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, [
                'label' => 'Nom complet',
                'attr' => ['placeholder' => 'Prénom Nom', 'maxlength' => 100],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Adresse e-mail (identifiant de connexion)',
                'attr' => ['placeholder' => 'prenom.nom@technoplus.ma'],
            ])
            ->add('role', ChoiceType::class, [
                'label' => 'Rôle',
                'choices' => array_flip(Utilisateur::ROLES),
                'attr' => ['data-role-utilisateur' => true],
            ])
            ->add('fournisseur', EntityType::class, [
                'label' => 'Fournisseur rattaché',
                'class' => Fournisseur::class,
                'choice_label' => 'nomEntreprise',
                'required' => false,
                'placeholder' => '— Sélectionner (comptes fournisseur uniquement) —',
                'query_builder' => fn (FournisseurRepository $r) => $r->createQueryBuilder('f')->orderBy('f.nomEntreprise', 'ASC'),
                'row_attr' => ['data-champ-fournisseur' => true],
            ])
            ->add('actif', CheckboxType::class, [
                'label' => 'Compte actif',
                'required' => false,
            ])
            ->add('motDePasseClair', RepeatedType::class, [
                'type' => PasswordType::class,
                'mapped' => false,
                'required' => $options['creation'],
                'invalid_message' => 'Les deux mots de passe ne correspondent pas.',
                'first_options' => [
                    'label' => $options['creation'] ? 'Mot de passe' : 'Nouveau mot de passe',
                    'help' => $options['creation'] ? '8 caractères minimum, avec au moins une lettre et un chiffre.' : 'Laisser vide pour conserver le mot de passe actuel.',
                    'attr' => ['autocomplete' => 'new-password', 'minlength' => 8],
                ],
                'second_options' => [
                    'label' => 'Confirmation du mot de passe',
                    'attr' => ['autocomplete' => 'new-password'],
                ],
                'constraints' => array_merge(
                    $options['creation'] ? [new Assert\NotBlank(message: 'Le mot de passe est obligatoire.')] : [],
                    self::contraintesMotDePasse(),
                ),
            ]);
    }

    /** @return Assert\Constraint[] */
    public static function contraintesMotDePasse(): array
    {
        return [
            new Assert\Length(min: 8, max: 4096, minMessage: 'Le mot de passe doit contenir au moins {{ limit }} caractères.'),
            new Assert\Regex(pattern: '/[A-Za-z]/', message: 'Le mot de passe doit contenir au moins une lettre.'),
            new Assert\Regex(pattern: '/\d/', message: 'Le mot de passe doit contenir au moins un chiffre.'),
        ];
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Utilisateur::class,
            'creation' => true,
        ]);
        $resolver->setAllowedTypes('creation', 'bool');
    }
}
