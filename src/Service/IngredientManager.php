<?php

namespace App\Service;

use App\Entity\Ingredient;
use App\Interface\IngredientManagerInterface;
use App\Repository\IngredientRepository;
use Doctrine\ORM\EntityManagerInterface;

class IngredientManager implements IngredientManagerInterface
{
    public function __construct(
        private readonly IngredientRepository $ingredientRepository,
        private readonly EntityManagerInterface $entityManager
    ) {
    }

    public function findOrCreate(string $name): Ingredient
    {
        $name = trim($name);
        $ingredient = $this->ingredientRepository->findOneByNameInsensitive($name);

        if ($ingredient) {
            return $ingredient;
        }

        $ingredient = new Ingredient();
        $ingredient->setName($name);

        $this->entityManager->persist($ingredient);
        $this->entityManager->flush();

        return $ingredient;
    }

     public function create(Ingredient $ingredient): void
    {
        $name = trim($ingredient->getName() ?? '');

        if ($name === '') {
            throw new \InvalidArgumentException(
                'Le nom de l’ingrédient ne peut pas être vide.'
            );
        }

        if ($this->ingredientRepository->findOneByNameInsensitive($name)) {
            throw new \InvalidArgumentException(
                'Cet ingrédient existe déjà.'
            );
        }

        $ingredient->setName($name);

        $this->entityManager->persist($ingredient);
        $this->entityManager->flush();
    }

    public function delete(Ingredient $ingredient): void
    {
        if (!$ingredient->getRecipeIngredients()->isEmpty()) {
            throw new \InvalidArgumentException(
                'Cet ingrédient est utilisé dans une ou plusieurs recettes et ne peut pas être supprimé.'
            );
        }

        $this->entityManager->remove($ingredient);
        $this->entityManager->flush();
    }
}