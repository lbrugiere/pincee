<?php

namespace App\Interface;

use App\Entity\Ingredient;

interface IngredientManagerInterface
{
    public function findOrCreate(string $name): Ingredient;

    public function create(Ingredient $ingredient): void;

    public function delete(Ingredient $ingredient): void;
}