<?php

namespace App\Repository;

use App\Entity\CollectionRecipe;
use App\Entity\RecipeCollection;
use App\Enum\RecipeVisibility;
use App\Entity\Recipe;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CollectionRecipe>
 */
class CollectionRecipeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CollectionRecipe::class);
    }

    public function findVisibleRecipesByCollection(RecipeCollection $collection): array
    {
        return $this->createQueryBuilder('cr')
            ->join('cr.recipe', 'r')
            ->andWhere('cr.recipeCollection = :collection')
            ->andWhere('r.isHidden = false')
            ->andWhere(
                '(r.visibility = :public OR r.author = :owner)'
            )
            ->setParameter('collection', $collection)
            ->setParameter('public', RecipeVisibility::PUBLIC)
            ->setParameter('owner', $collection->getOwner())
            ->orderBy('cr.addedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findOneByCollectionAndRecipe( RecipeCollection $collection, Recipe $recipe
    ): ?CollectionRecipe {
        return $this->createQueryBuilder('cr')
            ->andWhere('cr.recipeCollection = :collection')
            ->andWhere('cr.recipe = :recipe')
            ->setParameter('collection', $collection)
            ->setParameter('recipe', $recipe)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
