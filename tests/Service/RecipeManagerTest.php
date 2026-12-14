<?php

namespace App\Tests\Service;

use App\Entity\Ingredient;
use App\Entity\Recipe;
use App\Entity\RecipeIngredient;
use App\Entity\User;
use App\Service\RecipeImageManager;
use App\Service\RecipeManager;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

final class RecipeManagerTest extends TestCase
{
    public function testSameIngredientCannotBeAddedTwice(): void
    {
        $manager = new RecipeManager(
            $this->createStub(EntityManagerInterface::class),
            $this->createStub(RecipeImageManager::class)
        );

        $ingredient = new Ingredient();
        $ingredient->setName('Farine');

        $recipe = new Recipe();
        $recipe->addRecipeIngredient((new RecipeIngredient())->setIngredient($ingredient));
        $recipe->addRecipeIngredient((new RecipeIngredient())->setIngredient($ingredient));

        $this->expectException(\InvalidArgumentException::class);

        $manager->create($recipe, new User(), null);
    }
}