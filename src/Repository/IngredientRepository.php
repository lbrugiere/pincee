<?php

namespace App\Repository;

use App\Entity\Ingredient;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Ingredient>
 */
class IngredientRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Ingredient::class);
    }

    /**
     * Recherche un ingrédient par son nom sans tenir compte de la casse.
     * @return Ingredient|null
     */
    public function findOneByNameInsensitive(string $name): ?Ingredient
    {
        return $this->createQueryBuilder('i')
            ->andWhere('LOWER(i.name) = LOWER(:name)')
            ->setParameter('name', trim($name))
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Récupère tous les ingrédients par ordre alphabétique.
     * @return Ingredient[]
     */
    public function findAllOrderedByName(): array
    {
        return $this->createQueryBuilder('i')
            ->orderBy('i.name', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
