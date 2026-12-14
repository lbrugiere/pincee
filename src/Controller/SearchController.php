<?php

namespace App\Controller;

use App\Repository\IngredientRepository;
use App\Repository\RecipeRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class SearchController extends AbstractController
{
    #[Route('/que-cuisiner', name: 'app_search')]
    public function index(
        Request $request,
        IngredientRepository $ingredientRepository,
        RecipeRepository $recipeRepository
    ): Response {
        $ingredients = $ingredientRepository->findBy([], ['name' => 'ASC']);

        $ingredientIds = $request->query->all('ingredients');

        $recipes = [];

        if (!empty($ingredientIds)) {
            $ingredientIds = array_map('intval', $ingredientIds);

            $recipes = $recipeRepository->findMatchingRecipes(
                $ingredientIds,
                $this->getUser()
            );
        }

        return $this->render('search/index.html.twig', [
            'ingredients' => $ingredients,
            'selectedIngredientIds' => $ingredientIds,
            'recipes' => $recipes,
        ]);
    }
}
