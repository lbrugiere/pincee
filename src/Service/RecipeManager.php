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

    public function create(
        Recipe $recipe,
        User $author,
        ?UploadedFile $imageFile
    ): void {
        $this->validateIngredients($recipe);

        $recipe->setAuthor($author);

        $this->setStepPositions($recipe);

        if ($imageFile) {
            $filename = $this->recipeImageManager->upload($imageFile);
            $recipe->setImage($filename);
        }

        $this->entityManager->persist($recipe);
        $this->entityManager->flush();
    }

    public function update(
        Recipe $recipe,
        ?UploadedFile $imageFile
    ): void {
        $this->validateIngredients($recipe);

        $this->setStepPositions($recipe);

        // Remplacer l'image uniquement si une nouvelle est envoyée
        if ($imageFile) {
            $oldImage = $recipe->getImage();
            $newFilename = $this->recipeImageManager->upload($imageFile);

            $recipe->setImage($newFilename);

            $this->entityManager->flush();

            $this->recipeImageManager->delete($oldImage);

            return;
        }

        $this->entityManager->flush();
    }

    public function delete(Recipe $recipe): void
    {
        $image = $recipe->getImage();

        $this->entityManager->remove($recipe);
        $this->entityManager->flush();

        $this->recipeImageManager->delete($image);
    }

    private function validateIngredients(Recipe $recipe): void
    {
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
    }

    private function setStepPositions(Recipe $recipe): void
    {
        $position = 1;

        foreach ($recipe->getSteps() as $step) {
            $step->setPosition($position);
            $position++;
        }
    }
}