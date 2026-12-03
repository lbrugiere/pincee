<?php

namespace App\Interface;

use App\Entity\Ingredient;

interface IngredientManagerInterface
{
    public function findOrCreate(string $name): Ingredient;
}