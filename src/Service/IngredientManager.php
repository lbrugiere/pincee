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
}