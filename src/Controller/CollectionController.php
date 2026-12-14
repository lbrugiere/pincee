<?php

namespace App\Controller;

use App\Entity\RecipeCollection;
use App\Form\RecipeCollectionType;
use App\Repository\RecipeCollectionRepository;
use App\Repository\CollectionRecipeRepository;
use App\Interface\CollectionManagerInterface;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\User;
use App\Repository\RecipeRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_MEMBER')]
final class CollectionController extends AbstractController
{
    #[Route('/collections', name: 'app_collections')]
    public function index(RecipeCollectionRepository $collectionRepository): Response
    {
        $collections = $collectionRepository->findByOwner($this->getUser());

        return $this->render('collection/index.html.twig', [
            'collections' => $collections,
        ]);
    }

    #[Route('/collections/ajouter', name: 'app_collection_new', methods: ['GET', 'POST'])]
    public function new( Request $request, EntityManagerInterface $entityManager
    ): Response {
        $collection = new RecipeCollection();
        $collection->setOwner($this->getUser());

        $form = $this->createForm(RecipeCollectionType::class, $collection);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($collection);
            $entityManager->flush();

            $this->addFlash('success', 'Votre collection a bien été créée.');

            return $this->redirectToRoute('app_collection_show', ['id' => $collection->getId()]);
        }

        if ($form->isSubmitted() && !$form->isValid()) {
            foreach ($form->getErrors(true) as $error) {
                if ($error->getMessage() === 'Vous possédez déjà une collection avec ce nom.') {
                    $this->addFlash('danger', $error->getMessage());
                    break;
                }
            }
        }

        return $this->render('collection/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/collections/{id}', name: 'app_collection_show', requirements: ['id' => '\d+'])]
    public function show( int $id, RecipeCollectionRepository $collectionRepository, CollectionRecipeRepository $collectionRecipeRepository
    ): Response {
        $collection = $collectionRepository->findOneByIdAndOwner(
            $id,
            $this->getUser()
        );

        if (!$collection) {
            throw $this->createNotFoundException();
        }

        $recipes = $collectionRecipeRepository->findVisibleRecipesByCollection($collection);

        return $this->render('collection/show.html.twig', [
            'collection' => $collection,
            'recipes' => $recipes,
        ]);
    }

    #[Route('/collections/{id}/supprimer', name: 'app_collection_delete', methods: ['POST'])]
    public function delete( int $id, Request $request, RecipeCollectionRepository $collectionRepository, CollectionManagerInterface $collectionManager
    ): Response {
        $collection = $collectionRepository->findOneByIdAndOwner(
            $id,
            $this->getUser()
        );

        if (!$collection) {
            throw $this->createNotFoundException();
        }

        if (!$this->isCsrfTokenValid(
            'delete_collection_' . $collection->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException();
        }

        $collectionManager->removeCollection($collection);

        $this->addFlash('success', 'Votre collection a bien été supprimée.');

        return $this->redirectToRoute('app_collections');
    }

    #[Route('/recette/{id}/collections', name: 'app_collection_add_recipe', methods: ['POST'])]
    public function addRecipe( int $id, Request $request, RecipeRepository $recipeRepository, RecipeCollectionRepository $collectionRepository, CollectionManagerInterface $collectionManager
    ): Response {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $recipe = $recipeRepository->findVisibleById($id, $user);

        if (!$recipe) {
            throw $this->createNotFoundException('Cette recette n’existe pas.');
        }

        if (!$this->isCsrfTokenValid(
            'add_recipe_to_collections_' . $recipe->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException();
        }

        $collectionIds = $request->request->all('collectionIds');
        $collections = [];

        foreach ($collectionIds as $collectionId) {
            $collection = $collectionRepository->findOneByIdAndOwner(
                (int) $collectionId,
                $user
            );

            if (!$collection) {
                throw $this->createNotFoundException('Cette collection n’existe pas.');
            }

            $collections[] = $collection;
        }

        $addedCount = $collectionManager->addRecipeToCollections(
            $recipe,
            $collections
        );

        if ($addedCount > 0) {
            $this->addFlash('success', 'La recette a bien été ajoutée à vos collections.');
        } else {
            $this->addFlash('info', 'Cette recette était déjà présente dans les collections sélectionnées.');
        }

        return $this->redirectToRoute('app_recipe_show', [
            'id' => $recipe->getId(),
        ]);
    }

    #[Route(
    '/collections/{collectionId}/recette/{recipeId}/retirer',
    name: 'app_collection_remove_recipe',
    methods: ['POST']
)]
public function removeRecipe( int $collectionId, int $recipeId,
    Request $request,
    RecipeCollectionRepository $collectionRepository,
    RecipeRepository $recipeRepository,
    CollectionRecipeRepository $collectionRecipeRepository,
    CollectionManagerInterface $collectionManager
): Response {
    $collection = $collectionRepository->findOneByIdAndOwner(
        $collectionId,
        $this->getUser()
    );

    if (!$collection) {
        throw $this->createNotFoundException();
    }

    $recipe = $recipeRepository->find($recipeId);

    if (!$recipe) {
        throw $this->createNotFoundException();
    }

    $association = $collectionRecipeRepository->findOneByCollectionAndRecipe(
        $collection,
        $recipe
    );

    if (!$association) {
        throw $this->createNotFoundException();
    }

    if (!$this->isCsrfTokenValid(
        'remove_recipe_from_collection_' . $collectionId . '_' . $recipeId,
        $request->request->get('_token')
    )) {
        throw $this->createAccessDeniedException();
    }

    $collectionManager->removeRecipe($collection, $recipe);

    $this->addFlash('success', 'La recette a bien été retirée de cette collection.');

    return $this->redirectToRoute('app_collection_show', [
        'id' => $collection->getId(),
    ]);
}
}
