<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Ingredient;
use App\Repository\RecipeRepository;
use App\Repository\CategoryRepository;
use App\Repository\UserRepository;
use App\Repository\IngredientRepository;
use App\Interface\RecipeManagerInterface;
use App\Interface\UserManagerInterface;
use App\Interface\CategoryManagerInterface;
use App\Interface\IngredientManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[Route('/admin')]
final class AdminController extends AbstractController
{
    #[Route('/recettes', name: 'app_admin_recipes', methods: ['GET'])]
    public function recipes(RecipeRepository $recipeRepository): Response
    {
        $recipes = $recipeRepository->findAllForAdmin();

        return $this->render('admin/recipes.html.twig', [
            'recipes' => $recipes,
        ]);
    }

    #[Route('/recettes/{id}/supprimer', name: 'app_admin_recipe_delete', methods: ['POST'])]
    public function deleteRecipe( int $id, Request $request, RecipeRepository $recipeRepository, RecipeManagerInterface $recipeManager
    ): Response {
        $recipe = $recipeRepository->find($id);

        if (!$recipe) {
            throw $this->createNotFoundException('Cette recette n’existe pas.');
        }

        if (!$this->isCsrfTokenValid(
            'delete_recipe_' . $recipe->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $recipeManager->delete($recipe);
        $this->addFlash('success', 'La recette a bien été supprimée.');
        return $this->redirectToRoute('app_admin_recipes');
    }

    #[Route('/categories', name: 'app_admin_categories', methods: ['GET'])]
    public function categories(CategoryRepository $categoryRepository): Response
    {
        $categories = $categoryRepository->findAllOrderedByName();

        return $this->render('admin/categories.html.twig', [
            'categories' => $categories,
        ]);
    }

    #[Route('/categories/ajouter', name: 'app_admin_category_add', methods: ['POST'])]
    public function addCategory( Request $request, CategoryManagerInterface $categoryManager
    ): Response {
        if (!$this->isCsrfTokenValid(
            'add_category',
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $category = new Category();
        $category->setName($request->request->get('name', ''));

        try {
            $categoryManager->create($category);
            $this->addFlash('success', 'La catégorie a bien été ajoutée.');
        } catch (\InvalidArgumentException $exception) {
            $this->addFlash('danger', $exception->getMessage());
        }

        return $this->redirectToRoute('app_admin_categories');
    }

    #[Route('/categories/{id}/supprimer', name: 'app_admin_category_delete', methods: ['POST'])]
    public function deleteCategory( int $id, Request $request, CategoryRepository $categoryRepository, CategoryManagerInterface $categoryManager
    ): Response {
        $category = $categoryRepository->find($id);

        if (!$category) {
            throw $this->createNotFoundException('Cette catégorie n’existe pas.');
        }

        if (!$this->isCsrfTokenValid(
            'delete_category_' . $category->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        try {
            $categoryManager->delete($category);
            $this->addFlash('success', 'La catégorie a bien été supprimée.');
        } catch (\InvalidArgumentException $exception) {
            $this->addFlash('danger', $exception->getMessage());
        }

        return $this->redirectToRoute('app_admin_categories');
    }

    #[Route('/ingredients', name: 'app_admin_ingredients', methods: ['GET'])]
    public function ingredients(IngredientRepository $ingredientRepository): Response
    {
        $ingredients = $ingredientRepository->findAllOrderedByName();

        return $this->render('admin/ingredients.html.twig', [
            'ingredients' => $ingredients,
        ]);
    }

    #[Route('/ingredients/ajouter', name: 'app_admin_ingredient_add', methods: ['POST'])]
    public function addIngredient( Request $request, IngredientManagerInterface $ingredientManager
    ): Response {
        if (!$this->isCsrfTokenValid(
            'add_ingredient',
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $ingredient = new Ingredient();
        $ingredient->setName($request->request->get('name', ''));

        try {
            $ingredientManager->create($ingredient);
            $this->addFlash('success', 'L’ingrédient a bien été ajouté.');
        } catch (\InvalidArgumentException $exception) {
            $this->addFlash('danger', $exception->getMessage());
        }

        return $this->redirectToRoute('app_admin_ingredients');
    }

    #[Route('/ingredients/{id}/supprimer', name: 'app_admin_ingredient_delete', methods: ['POST'])]
    public function deleteIngredient( int $id, Request $request, IngredientRepository $ingredientRepository, IngredientManagerInterface $ingredientManager
    ): Response {
        $ingredient = $ingredientRepository->find($id);

        if (!$ingredient) {
            throw $this->createNotFoundException('Cet ingrédient n’existe pas.');
        }

        if (!$this->isCsrfTokenValid(
            'delete_ingredient_' . $ingredient->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        try {
            $ingredientManager->delete($ingredient);
            $this->addFlash('success', 'L’ingrédient a bien été supprimé.');
        } catch (\InvalidArgumentException $exception) {
            $this->addFlash('danger', $exception->getMessage());
        }

        return $this->redirectToRoute('app_admin_ingredients');
    }

    #[Route('/utilisateurs', name: 'app_admin_users', methods: ['GET'])]
    public function users(UserRepository $userRepository): Response
    {
        $users = $userRepository->findAllOrderedByNewest();

        return $this->render('admin/users.html.twig', [
            'users' => $users,
        ]);
    }

    #[Route('/utilisateurs/{id}/supprimer', name: 'app_admin_user_delete', methods: ['POST'])]
    public function deleteUser( int $id, Request $request, UserRepository $userRepository, UserManagerInterface $userManager
    ): Response {
        $user = $userRepository->find($id);

        if (!$user) {
            throw $this->createNotFoundException('Cet utilisateur n’existe pas.');
        }

        if (!$this->isCsrfTokenValid(
            'delete_user_' . $user->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        if ($this->getUser()->getUserIdentifier() === $user->getUserIdentifier()) {
            $this->addFlash('danger', 'Vous ne pouvez pas supprimer votre propre compte depuis cette page.');

            return $this->redirectToRoute('app_admin_users');
        }

        $adminCount = 0;

        foreach ($userRepository->findAll() as $existingUser) {
            if (in_array('ROLE_ADMIN', $existingUser->getRoles(), true)) {
                $adminCount++;
            }
        }

        if (
            in_array('ROLE_ADMIN', $user->getRoles(), true)
            && $adminCount <= 1
        ) {
            $this->addFlash('danger', 'Impossible de supprimer le dernier administrateur.');
            return $this->redirectToRoute('app_admin_users');
        }

        $userManager->delete($user);
        $this->addFlash('success', 'Le compte utilisateur a bien été supprimé.');
        return $this->redirectToRoute('app_admin_users');
    }
}