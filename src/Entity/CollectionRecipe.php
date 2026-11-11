<?php

namespace App\Entity;

use App\Repository\CollectionRecipeRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CollectionRecipeRepository::class)]
#[ORM\Table(name: 'collection_recipe')]
#[ORM\UniqueConstraint(
    name: 'UNIQ_COLLECTION_RECIPE',
    columns: ['recipe_collection_id', 'recipe_id']
)]
class CollectionRecipe
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private \DateTimeImmutable $addedAt;

    #[ORM\ManyToOne(inversedBy: 'collectionRecipes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?RecipeCollection $recipeCollection = null;

    #[ORM\ManyToOne(inversedBy: 'collectionRecipes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Recipe $recipe = null;

    public function __construct()
    {
        $this->addedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAddedAt(): \DateTimeImmutable
    {
        return $this->addedAt;
    }

    public function setAddedAt(\DateTimeImmutable $addedAt): static
    {
        $this->addedAt = $addedAt;

        return $this;
    }

    public function getRecipeCollection(): ?RecipeCollection
    {
        return $this->recipeCollection;
    }

    public function setRecipeCollection(RecipeCollection $recipeCollection): static
    {
        $this->recipeCollection = $recipeCollection;

        return $this;
    }

    public function getRecipe(): ?Recipe
    {
        return $this->recipe;
    }

    public function setRecipe(Recipe $recipe): static
    {
        $this->recipe = $recipe;

        return $this;
    }
}
