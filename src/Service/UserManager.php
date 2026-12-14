<?php

namespace App\Service;

use App\Entity\User;
use App\Interface\UserManagerInterface;
use App\Repository\RecipeCollectionRepository;
use Doctrine\ORM\EntityManagerInterface;

class UserManager implements UserManagerInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly RecipeImageManager $recipeImageManager,
        private readonly RecipeCollectionRepository $recipeCollectionRepository
    ) {
    }

    public function delete(User $user): void
    {
        $images = [];

        foreach ($user->getRecipes() as $recipe) {
            if ($recipe->getImage() !== null) {
                $images[] = $recipe->getImage();
            }
        }

        $collections = $this->recipeCollectionRepository->findByOwner($user);

        foreach ($collections as $collection) {
            foreach ($collection->getCollectionRecipes() as $collectionRecipe) {
                $this->entityManager->remove($collectionRecipe);
            }

            $this->entityManager->remove($collection);
        }

        foreach ($user->getRecipes() as $recipe) {
            $this->entityManager->remove($recipe);
        }

        $this->entityManager->remove($user);

        $this->entityManager->flush();

        foreach ($images as $image) {
            $this->recipeImageManager->delete($image);
        }
    }
}