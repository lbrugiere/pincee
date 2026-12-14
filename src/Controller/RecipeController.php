<?php

namespace App\Controller;

use App\Entity\Recipe;
use App\Entity\RecipeIngredient;
use App\Entity\User;
use App\Form\RecipeType;
use App\Interface\RecipeManagerInterface;
use App\Interface\IngredientManagerInterface;
use App\Repository\RecipeRepository;
use App\Repository\RecipeCollectionRepository;
use App\Repository\CategoryRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final class RecipeController extends AbstractController
{
    #[IsGranted('ROLE_MEMBER')]
    #[Route('/recette/ajouter', name: 'app_recipe_new', methods: ['GET', 'POST'])]
    public function new( Request $request, RecipeManagerInterface $recipeManager
    ): Response {
        $recipe = new Recipe();
        $recipe->addRecipeIngredient(new RecipeIngredient());

        $form = $this->createForm(RecipeType::class, $recipe);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user = $this->getUser();

            if (!$user instanceof User) {
                throw $this->createAccessDeniedException();
            }

            $imageFile = $form->get('image')->getData();

            try {
                $recipeManager->create($recipe, $user, $imageFile);

                $this->addFlash('success', 'Votre recette a bien été créée.');

                return $this->redirectToRoute('app_recipe_show', ['id' => $recipe->getId()]);
            } catch (\InvalidArgumentException $exception) {
                $form->addError(new FormError($exception->getMessage()));
            }
        }

        return $this->render('recipe/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/', name: 'app_discover', methods: ['GET'])]
    public function index( Request $request, RecipeRepository $recipeRepository, CategoryRepository $categoryRepository
    ): Response {
        $categoryId = $request->query->get('category');

        $category = $categoryId
            ? $categoryRepository->find($categoryId)
            : null;

        $recipes = $recipeRepository->findPublicRecipes($category);
        $categories = $categoryRepository->findAllOrderedByName();

        return $this->render('discover/index.html.twig', [
            'recipes' => $recipes,
            'categories' => $categories,
            'selectedCategory' => $category,
        ]);
    }

    #[Route('/recette/{id}', name: 'app_recipe_show', methods: ['GET'])]
    public function show( int $id, RecipeRepository $recipeRepository, RecipeCollectionRepository $collectionRepository
    ): Response {
        $user = $this->getUser();

        $recipe = $recipeRepository->findVisibleById(
            $id,
            $user instanceof User ? $user : null
        );

        if (!$recipe) {
            throw $this->createNotFoundException('Cette recette n’existe pas.');
        }

        $collections = [];

        if ($user instanceof User) {
            $collections = $collectionRepository->findByOwner($user);
        }

        return $this->render('recipe/show.html.twig', [
            'recipe' => $recipe,
            'collections' => $collections,
        ]);
    }


    #[IsGranted('ROLE_MEMBER')]
    #[Route('/recette/{id}/modifier', name: 'app_recipe_edit', methods: ['GET', 'POST'])]
    public function edit( int $id, Request $request, RecipeRepository $recipeRepository, RecipeManagerInterface $recipeManager
    ): Response {
        $recipe = $recipeRepository->find($id);

        if (!$recipe) {
            throw $this->createNotFoundException('Cette recette n’existe pas.');
        }

        $user = $this->getUser();

        if (
            $recipe->getAuthor() !== $user
            && !$this->isGranted('ROLE_ADMIN')
        ) {
            throw $this->createAccessDeniedException();
        }

        $form = $this->createForm(RecipeType::class, $recipe);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $imageFile = $form->get('image')->getData();

            try {
                $recipeManager->update($recipe, $imageFile);

                $this->addFlash('success', 'Votre recette a bien été modifiée.');

                return $this->redirectToRoute('app_recipe_show', [
                    'id' => $recipe->getId(),
                ]);
            } catch (\InvalidArgumentException $exception) {
                $form->addError(new FormError($exception->getMessage()));
            }
        }

        return $this->render('recipe/edit.html.twig', [
            'form' => $form,
            'recipe' => $recipe,
        ]);
    }


    #[IsGranted('ROLE_MEMBER')]
    #[Route('/recette/{id}/supprimer', name: 'app_recipe_delete', methods: ['POST'])]
    public function delete(
        int $id,
        Request $request,
        RecipeRepository $recipeRepository,
        RecipeManagerInterface $recipeManager
    ): Response {
        $recipe = $recipeRepository->find($id);

        if (!$recipe) {
            throw $this->createNotFoundException('Cette recette n’existe pas.');
        }

        $user = $this->getUser();

        if (
            $recipe->getAuthor() !== $user
            && !$this->isGranted('ROLE_ADMIN')
        ) {
            throw $this->createAccessDeniedException();
        }

        if (!$this->isCsrfTokenValid(
            'delete_recipe_' . $recipe->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $recipeManager->delete($recipe);

        $this->addFlash('success', 'Votre recette a bien été supprimée.');

        return $this->redirectToRoute('app_carnet');
    }

    #[IsGranted('ROLE_MEMBER')]
    #[Route('/ingredient/ajouter', name: 'app_ingredient_create', methods: ['POST'])]
    public function createIngredient( Request $request, IngredientManagerInterface $ingredientManager, CsrfTokenManagerInterface $csrfTokenManager
    ): JsonResponse {
        $csrfToken = new CsrfToken(
            'create_ingredient',
            $request->headers->get('X-CSRF-TOKEN')
        );

        if (!$csrfTokenManager->isTokenValid($csrfToken)) {
            return $this->json([
                'error' => 'Jeton de sécurité invalide.',
            ], Response::HTTP_FORBIDDEN);
        }
        
        $data = json_decode($request->getContent(), true);
        $name = trim($data['name'] ?? '');

        if ($name === '') {
            return $this->json([
                'error' => 'Le nom de l’ingrédient est obligatoire.',
            ], Response::HTTP_BAD_REQUEST);
        }

        if (mb_strlen($name) > 100) {
            return $this->json([
                'error' => 'Le nom de l’ingrédient ne doit pas dépasser 100 caractères.',
            ], Response::HTTP_BAD_REQUEST);
        }

        $ingredient = $ingredientManager->findOrCreate($name);

        return $this->json([
            'value' => $ingredient->getId(),
            'text' => $ingredient->getName(),
        ]);
    }
}
