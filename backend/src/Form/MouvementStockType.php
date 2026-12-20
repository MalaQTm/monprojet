<?php

namespace App\Form;

use App\Dto\MouvementStockDto;
use App\Entity\Fournisseur;
use App\Entity\Mouvement;
use App\Entity\Produit;
use App\Repository\FournisseurRepository;
use App\Repository\ProduitRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Formulaire commun aux entrées (4.5) et aux sorties (4.6) de stock.
 */
class MouvementStockType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $entree = $options['type'] === Mouvement::TYPE_ENTREE;

        $builder
            ->add('produit', EntityType::class, [
                'label' => 'Produit',
                'class' => Produit::class,
                'choice_label' => fn (Produit $p) => sprintf('%s — %s (stock : %d)', $p->getReference(), $p->getNom(), $p->getQuantite()),
                'choice_attr' => fn (Produit $p) => [
                    'data-stock' => $p->getQuantite(),
                    'data-seuil' => $p->getSeuilAlerte(),
                    'data-fournisseur' => $p->getFournisseur()?->getId(),
                ],
                'placeholder' => '— Choisir un produit —',
                'query_builder' => fn (ProduitRepository $r) => $r->actifsQB(),
                'attr' => ['data-mouvement-produit' => true],
            ])
            ->add('quantite', IntegerType::class, [
                'label' => $entree ? 'Quantité reçue' : 'Quantité à sortir',
                'attr' => ['min' => 1, 'step' => 1, 'placeholder' => '0', 'data-mouvement-quantite' => true],
            ])
            ->add('date', DateType::class, [
                'label' => $entree ? 'Date de réception' : 'Date de sortie',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'attr' => ['max' => (new \DateTimeImmutable())->format('Y-m-d')],
            ])
            ->add('motif', ChoiceType::class, [
                'label' => 'Motif',
                'choices' => $entree ? Mouvement::MOTIFS_ENTREE : Mouvement::MOTIFS_SORTIE,
                'placeholder' => $entree ? false : '— Choisir un motif —',
            ])
            ->add('commentaire', TextareaType::class, [
                'label' => 'Commentaire',
                'required' => false,
                'attr' => ['rows' => 2, 'maxlength' => 500, 'placeholder' => $entree ? 'N° de bon de livraison, observations…' : 'N° de facture client, service demandeur…'],
            ]);

        if ($entree) {
            $builder->add('fournisseur', EntityType::class, [
                'label' => 'Fournisseur',
                'class' => Fournisseur::class,
                'choice_label' => 'nomEntreprise',
                'required' => false,
                'placeholder' => '— Aucun / non applicable —',
                'query_builder' => fn (FournisseurRepository $r) => $r->actifsQB(),
                'attr' => ['data-mouvement-fournisseur' => true],
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => MouvementStockDto::class]);
        $resolver->setRequired('type');
        $resolver->setAllowedValues('type', [Mouvement::TYPE_ENTREE, Mouvement::TYPE_SORTIE]);
    }
}
