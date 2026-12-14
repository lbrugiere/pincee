<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\RecipeRepository;
use App\Repository\CategoryRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_MEMBER')]
final class CarnetController extends AbstractController
{
    #[Route('/carnet', name: 'app_carnet', methods: ['GET'])]
    public function index( Request $request, RecipeRepository $recipeRepository, CategoryRepository $categoryRepository
    ): Response {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $categoryId = $request->query->get('category');

        $category = $categoryId
            ? $categoryRepository->find($categoryId)
            : null;

        $recipes = $recipeRepository->findByAuthor($user, $category);
        $categories = $categoryRepository->findAllOrderedByName();

        return $this->render('carnet/index.html.twig', [
            'recipes' => $recipes,
            'categories' => $categories,
            'selectedCategory' => $category,
        ]);
    }
}