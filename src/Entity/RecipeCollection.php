<?php

namespace App\Entity;

use App\Repository\RecipeCollectionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity(repositoryClass: RecipeCollectionRepository::class)]
#[ORM\Table(name: 'recipe_collection')]
#[ORM\UniqueConstraint(
    name: 'UNIQ_RECIPE_COLLECTION_OWNER_NAME',
    columns: ['owner_id', 'name']
)]
#[UniqueEntity(
    fields: ['owner', 'name'],
    message: 'Vous possédez déjà une collection avec ce nom.'
)]
class RecipeCollection
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $description = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\ManyToOne(inversedBy: 'recipeCollections')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $owner = null;

    /**
     * @var Collection<int, CollectionRecipe>
     */
    #[ORM\OneToMany(targetEntity: CollectionRecipe::class, mappedBy: 'recipeCollection', orphanRemoval: true)]
    private Collection $collectionRecipes;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->collectionRecipes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getOwner(): ?User
    {
        return $this->owner;
    }

    public function setOwner(User $owner): static
    {
        $this->owner = $owner;

        return $this;
    }

    /**
     * @return Collection<int, CollectionRecipe>
     */
    public function getCollectionRecipes(): Collection
    {
        return $this->collectionRecipes;
    }

    public function addCollectionRecipe(CollectionRecipe $collectionRecipe): static
    {
        if (!$this->collectionRecipes->contains($collectionRecipe)) {
            $this->collectionRecipes->add($collectionRecipe);
            $collectionRecipe->setRecipeCollection($this);
        }

        return $this;
    }

    public function removeCollectionRecipe(CollectionRecipe $collectionRecipe): static
    {
        $this->collectionRecipes->removeElement($collectionRecipe);

        return $this;
    }
}
