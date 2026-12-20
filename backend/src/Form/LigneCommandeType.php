<?php

namespace App\Form;

use App\Entity\LigneCommande;
use App\Entity\Produit;
use App\Repository\ProduitRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class LigneCommandeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('produit', EntityType::class, [
                'label' => 'Produit',
                'class' => Produit::class,
                'choice_label' => fn (Produit $p) => sprintf('%s — %s', $p->getReference(), $p->getNom()),
                'choice_attr' => fn (Produit $p) => ['data-prix' => $p->getPrixAchat()],
                'placeholder' => '— Produit —',
                'query_builder' => fn (ProduitRepository $r) => $r->actifsQB(),
                'attr' => ['data-ligne-produit' => true],
            ])
            ->add('quantite', IntegerType::class, [
                'label' => 'Quantité',
                'attr' => ['min' => 1, 'step' => 1, 'data-ligne-quantite' => true],
            ])
            ->add('prixUnitaire', NumberType::class, [
                'label' => 'Prix unitaire HT (DH)',
                'input' => 'string',
                'scale' => 2,
                'html5' => true,
                'attr' => ['min' => 0, 'step' => '0.01', 'data-ligne-prix' => true],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => LigneCommande::class]);
    }
}
