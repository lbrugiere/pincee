<?php

namespace App\Service;

use App\Entity\Category;
use App\Interface\CategoryManagerInterface;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;

class CategoryManager implements CategoryManagerInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CategoryRepository $categoryRepository
    ) {
    }

    public function create(Category $category): void
    {
        $name = trim($category->getName() ?? '');

        if ($name === '') {
            throw new \InvalidArgumentException(
                'Le nom de la catégorie ne peut pas être vide.'
            );
        }

        if ($this->categoryRepository->findOneByNameInsensitive($name)) {
            throw new \InvalidArgumentException(
                'Cette catégorie existe déjà.'
            );
        }

        $category->setName($name);

        $this->entityManager->persist($category);
        $this->entityManager->flush();
    }

    public function delete(Category $category): void
    {
        if (!$category->getRecipes()->isEmpty()) {
            throw new \InvalidArgumentException(
                'Cette catégorie est utilisée par une ou plusieurs recettes et ne peut pas être supprimée.'
            );
        }

        $this->entityManager->remove($category);
        $this->entityManager->flush();
    }
}
