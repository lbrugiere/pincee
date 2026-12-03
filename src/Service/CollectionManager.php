<?php

namespace App\Service;

use App\Entity\CollectionRecipe;
use App\Entity\Recipe;
use App\Entity\RecipeCollection;
use App\Interface\CollectionManagerInterface;
use App\Repository\CollectionRecipeRepository;
use Doctrine\ORM\EntityManagerInterface;

class CollectionManager implements CollectionManagerInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CollectionRecipeRepository $collectionRecipeRepository
    ) {
    }

    public function addRecipeToCollections( Recipe $recipe, array $collections
    ): int {
        $addedCount = 0;

        foreach ($collections as $collection) {
            if (!$collection instanceof RecipeCollection) {
                continue;
            }

            $existingAssociation = $this->collectionRecipeRepository
                ->findOneByCollectionAndRecipe($collection, $recipe);

            if ($existingAssociation) {
                continue;
            }

            $association = new CollectionRecipe();
            $association->setRecipeCollection($collection);
            $association->setRecipe($recipe);

            $this->entityManager->persist($association);
            $addedCount++;
        }

        $this->entityManager->flush();

        return $addedCount;
    }

    public function removeRecipe( RecipeCollection $collection, Recipe $recipe
    ): void {
        $association = $this->collectionRecipeRepository
            ->findOneByCollectionAndRecipe($collection, $recipe);

        if (!$association) {
            return;
        }

        $this->entityManager->remove($association);
        $this->entityManager->flush();
    }

    public function removeCollection(RecipeCollection $collection): void
    {
        $this->entityManager->remove($collection);
        $this->entityManager->flush();
    }
}