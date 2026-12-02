<?php

namespace App\Form;

use App\Entity\Ingredient;
use App\Entity\RecipeIngredient;
use App\Enum\IngredientUnit;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class RecipeIngredientType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('ingredient', EntityType::class, [
                'class' => Ingredient::class,
                'choice_label' => 'name',
                'label' => 'Ingrédient',
                'placeholder' => 'Choisissez un ingrédient',
                'required' => true,
                'attr' => [
                    'data-controller' => 'ingredient-autocomplete',
                ],
                'row_attr' => [
                'class' => 'ingredient-field',
                ],
            ])
            ->add('quantity', NumberType::class, [
                'label' => 'Quantité',
                'required' => false,
                'scale' => 2,
                'attr' => [
                    'placeholder' => 'Ex. : 200',
                    'min' => 0,
                ],
                'row_attr' => [
                'class' => 'quantity-field',
                ],
            ])
            ->add('unit', EnumType::class, [
                'class' => IngredientUnit::class,
                'label' => 'Unité',
                'required' => false,
                'placeholder' => 'Unité',
                'choice_label' => fn (IngredientUnit $choice) => $choice->value,
                'attr' => [
                    'data-controller' => 'select',
                ],
                'row_attr' => [
                'class' => 'unit-field',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => RecipeIngredient::class,
            'row_attr' => [
            'class' => 'row g-3 align-items-end',
            ],
        ]);
    }
}