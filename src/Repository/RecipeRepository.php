<?php

namespace App\Repository;

use App\Entity\Recipe;
use App\Enum\RecipeVisibility;
use App\Entity\User;
use App\Entity\Category;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Recipe>
 */
class RecipeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Recipe::class);
    }

    /**
     * Récupère les recettes publiques pour la page d'accueil.
     * @return Recipe[]
     */
    public function findPublicRecipes(?Category $category = null): array
    {
        $queryBuilder = $this->createQueryBuilder('r')
            ->andWhere('r.visibility = :visibility')
            ->andWhere('r.isHidden = false')
            ->setParameter('visibility', RecipeVisibility::PUBLIC)
            ->orderBy('r.createdAt', 'DESC');

        if ($category !== null) {
            $queryBuilder
                ->andWhere('r.category = :category')
                ->setParameter('category', $category);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    /**
     * Récupère une recette si elle est publique ou appartient à l'utilisateur connecté.
     * @return Recipe|null
     */
    public function findVisibleById(int $id, ?User $user): ?Recipe
    {
        $queryBuilder = $this->createQueryBuilder('r')
            ->andWhere('r.id = :id')
            ->andWhere('r.isHidden = false')
            ->setParameter('id', $id);

        if ($user === null) {
            $queryBuilder
                ->andWhere('r.visibility = :visibility')
                ->setParameter('visibility', RecipeVisibility::PUBLIC);
        } else {
            $queryBuilder
                ->andWhere(
                    'r.visibility = :visibility OR r.author = :user'
                )
                ->setParameter('visibility', RecipeVisibility::PUBLIC)
                ->setParameter('user', $user);
        }

        return $queryBuilder->getQuery()->getOneOrNullResult();
    }

    /**
     * Récupère les recettes d'un utilisateur pour son carnet.
     * @return Recipe[]
     */
    public function findByAuthor(User $author, ?Category $category = null): array
    {
        $queryBuilder = $this->createQueryBuilder('r')
            ->andWhere('r.author = :author')
            ->andWhere('r.isHidden = false')
            ->setParameter('author', $author)
            ->orderBy('r.createdAt', 'DESC');

        if ($category !== null) {
            $queryBuilder
                ->andWhere('r.category = :category')
                ->setParameter('category', $category);
        }

        return $queryBuilder->getQuery()->getResult();
    }
}
