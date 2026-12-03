<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\RecipeRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_MEMBER')]
final class CarnetController extends AbstractController
{
    #[Route('/carnet', name: 'app_carnet')]
    public function index(RecipeRepository $recipeRepository): Response
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $recipes = $recipeRepository->findByAuthor($user);

        return $this->render('carnet/index.html.twig', [
            'recipes' => $recipes,
        ]);
    }
}