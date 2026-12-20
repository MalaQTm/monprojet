<?php

namespace App\Form;

use App\Entity\Categorie;
use App\Entity\Fournisseur;
use App\Entity\Produit;
use App\Repository\CategorieRepository;
use App\Repository\FournisseurRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProduitType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $prix = [
            'input' => 'string',
            'scale' => 2,
            'html5' => true,
            'attr' => ['min' => 0, 'step' => '0.01', 'placeholder' => '0.00'],
        ];

        $builder
            ->add('reference', TextType::class, [
                'label' => 'Référence',
                'help' => 'Unique. Lettres majuscules, chiffres et tirets (ex. : PC-HP-450G9).',
                'attr' => ['placeholder' => 'PC-HP-450G9', 'maxlength' => 50, 'class' => 'text-uppercase', 'pattern' => '[A-Za-z0-9][A-Za-z0-9\-_.]*'],
            ])
            ->add('nom', TextType::class, [
                'label' => 'Nom du produit',
                'attr' => ['placeholder' => 'Ex. : Ordinateur portable HP ProBook 450 G9', 'maxlength' => 150],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => ['rows' => 3, 'maxlength' => 2000],
            ])
            ->add('categorie', EntityType::class, [
                'label' => 'Catégorie',
                'class' => Categorie::class,
                'choice_label' => 'nom',
                'placeholder' => '— Choisir une catégorie —',
                'query_builder' => fn (CategorieRepository $r) => $r->createQueryBuilder('c')->orderBy('c.nom', 'ASC'),
            ])
            ->add('fournisseur', EntityType::class, [
                'label' => 'Fournisseur principal',
                'class' => Fournisseur::class,
                'choice_label' => 'nomEntreprise',
                'required' => false,
                'placeholder' => '— Aucun —',
                'query_builder' => fn (FournisseurRepository $r) => $r->actifsQB(),
            ])
            ->add('prixAchat', NumberType::class, ['label' => "Prix d'achat (DH)"] + $prix)
            ->add('prixVente', NumberType::class, ['label' => 'Prix de vente (DH)'] + $prix)
            ->add('quantite', IntegerType::class, [
                'label' => $options['creation'] ? 'Quantité initiale' : 'Quantité en stock',
                'disabled' => !$options['creation'],
                'help' => $options['creation'] ? 'Stock de départ du produit.' : 'Modifiable uniquement par une entrée ou une sortie de stock.',
                'attr' => ['min' => 0, 'step' => 1],
            ])
            ->add('seuilAlerte', IntegerType::class, [
                'label' => "Seuil d'alerte",
                'help' => 'Une alerte apparaît quand le stock est inférieur ou égal à ce seuil.',
                'attr' => ['min' => 0, 'step' => 1],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Produit::class,
            'creation' => true,
        ]);
        $resolver->setAllowedTypes('creation', 'bool');
    }
}
