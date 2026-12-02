<?php

namespace App\Service;

use App\Entity\Recipe;
use App\Entity\User;
use App\Interface\RecipeManagerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class RecipeManager implements RecipeManagerInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly RecipeImageManager $recipeImageManager
    ) {
    }

    public function create( Recipe $recipe, User $author, ?UploadedFile $imageFile
    ): void {
        // Vérifier les doublons d'ingrédients
        $ingredientIds = [];

        foreach ($recipe->getRecipeIngredients() as $recipeIngredient) {
            $ingredient = $recipeIngredient->getIngredient();

            if ($ingredient === null) {
                continue;
            }

            $ingredientId = $ingredient->getId();

            if (in_array($ingredientId, $ingredientIds, true)) {
                throw new \InvalidArgumentException(
                    'Un même ingrédient ne peut être ajouté qu’une seule fois.'
                );
            }

            $ingredientIds[] = $ingredientId;
        }

        // Associer la recette à son auteur
        $recipe->setAuthor($author);

        // Attribuer une position à chaque étape
        $position = 1;

        foreach ($recipe->getSteps() as $step) {
            $step->setPosition($position);
            $position++;
        }

        // Gérer la photo si elle existe
        if ($imageFile) {
            $filename = $this->recipeImageManager->upload($imageFile);
            $recipe->setImage($filename);
        }

        // Enregistrer la recette
        $this->entityManager->persist($recipe);
        $this->entityManager->flush();
    }
}