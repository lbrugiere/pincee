<?php

namespace App\Repository;

use App\Entity\Recipe;
use App\Enum\RecipeVisibility;
use App\Enum\IngredientUnit;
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

    /**
     * Récupère les recettes accessibles et calcule leur correspondance
     * avec les ingrédients sélectionnés.
     * @param int[] $ingredientIds
     * @return array<int, array{
     *     recipe: Recipe,
     *     score: float,
     *     matched: int,
     *     missing: int
     * }>
     */
    public function findMatchingRecipes(array $ingredientIds, User $user): array
    {
        if (empty($ingredientIds)) {
            return [];
        }

        $recipes = $this->createQueryBuilder('r')
            ->distinct()
            ->innerJoin('r.recipeIngredients', 'ri')
            ->innerJoin('ri.ingredient', 'i')
            ->andWhere('i.id IN (:ingredientIds)')
            ->andWhere('r.isHidden = false')
            ->andWhere('(r.author = :user OR r.visibility = :visibility)')
            ->setParameter('ingredientIds', $ingredientIds)
            ->setParameter('user', $user)
            ->setParameter('visibility', RecipeVisibility::PUBLIC)
            ->getQuery()
            ->getResult();

        $results = [];

        foreach ($recipes as $recipe) {
            $total = 0;
            $matched = 0;

            foreach ($recipe->getRecipeIngredients() as $recipeIngredient) {
                // Les ingrédients "au goût" ne sont pas comptabilisés.
                if ($recipeIngredient->getUnit() === IngredientUnit::TO_TASTE) {
                    continue;
                }

                $total++;

                if (in_array(
                    $recipeIngredient->getIngredient()->getId(),
                    $ingredientIds
                )) {
                    $matched++;
                }
            }

            // On exclut les recettes sans ingrédient comptabilisable.
            if ($total === 0 || $matched === 0) {
                continue;
            }

            $missing = $total - $matched;
            $score = ($matched / $total) * 100;

            $results[] = [
                'recipe' => $recipe,
                'score' => $score,
                'matched' => $matched,
                'missing' => $missing,
            ];
        }

        // Meilleur score d'abord, puis moins d'ingrédients manquants.
        usort($results, static function (array $a, array $b): int {
            return ($b['score'] <=> $a['score'])
                ?: ($a['missing'] <=> $b['missing']);
        });

        return $results;
    }

    /**
     * Récupère toutes les recettes pour l'administration.
     * @return Recipe[]
     */
    public function findAllForAdmin(): array
    {
        return $this->createQueryBuilder('r')
            ->orderBy('r.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

}
