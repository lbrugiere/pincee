<?php

namespace App\Interface;

use App\Entity\Recipe;
use App\Entity\RecipeCollection;
use App\Entity\User;

interface CollectionManagerInterface
{
    public function addRecipeToCollections( Recipe $recipe, array $collections ): int;

    public function removeRecipe( RecipeCollection $collection, Recipe $recipe ): void;

    public function removeCollection(RecipeCollection $collection): void;
}