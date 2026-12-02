<?php

namespace App\Form;

use App\Entity\Category;
use App\Entity\Recipe;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use App\Enum\RecipeVisibility;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\FileType;

class RecipeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Nom de la recette',
                'required' => true,
                'attr' => [
                    'placeholder' => 'Ex. : Gratin de courge au chèvre',
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => true,
                'attr' => [
                    'placeholder' => 'Présentez votre recette...',
                    'rows' => 3,
                ],
            ])
            ->add('prepTime', IntegerType::class, [
                'label' => 'Temps de préparation (minutes)',
                'required' => true,
                'attr' => [
                    'min' => 1,
                    'inputmode' => 'numeric',
                    'placeholder' => 'Ex. : 30',
                ]
            ])
            ->add('cookTime', IntegerType::class, [
                'label' => 'Temps de cuisson (minutes)',
                'required' => false,
                'attr' => [
                    'min' => 0,
                    'inputmode' => 'numeric',
                    'placeholder' => 'Ex. : 30',
                ]
            ])
            ->add('servings', IntegerType::class, [
                'label' => 'Nombre de personnes',
                'required' => false,
                'attr' => [
                    'min' => 1,
                    'inputmode' => 'numeric',
                    'placeholder' => 'Ex. : 4',
                ]
            ])
            ->add('visibility', EnumType::class, [
                'class' => RecipeVisibility::class,
                'label' => 'Visibilité',
                'choice_label' => fn (RecipeVisibility $choice) => match ($choice) {
                    RecipeVisibility::PUBLIC => 'Publique',
                    RecipeVisibility::PRIVATE => 'Privée',
                },
                'required' => true,
                'attr' => [
                    'data-controller' => 'select',
                ]
            ])
            ->add('category', EntityType::class, [
                'class' => Category::class,
                'choice_label' => 'name',
                'label' => 'Catégorie',
                'placeholder' => 'Choisissez une catégorie',
                'required' => true,
                'attr' => [
                    'data-controller' => 'select',
                ]
            ])
            ->add('image', FileType::class, [
                'label' => 'Photo de la recette',
                'mapped' => false,
                'required' => false,
                'attr' => [
                    'accept' => 'image/*',
                ],
            ])
            ->add('recipeIngredients', CollectionType::class, [
                'entry_type' => RecipeIngredientType::class,
                'entry_options' => [
                    'label' => false,
                    'attr' => [
                        'class' => 'recipe-ingredient-row',
                    ],
                ],
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
                'label' => false,
                'prototype' => true,
            ])
            ->add('steps', CollectionType::class, [
                'entry_type' => StepType::class,
                'entry_options' => [
                    'label' => false,
                ],
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
                'label' => false,
                'prototype' => true,
            ]);    
    }   

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Recipe::class,
        ]);
    }
}
