<?php

namespace App\Controller;

use App\Entity\Recipe;
use App\Entity\RecipeIngredient;
use App\Entity\User;
use App\Form\RecipeType;
use App\Interface\RecipeManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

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

                return $this->redirectToRoute('app_recipe_new');
            } catch (\InvalidArgumentException $exception) {
                $form->addError(new FormError($exception->getMessage()));
            }
        }

        return $this->render('recipe/new.html.twig', [
            'form' => $form,
        ]);
    }
}
