<?php

namespace App\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use App\Entity\Category;
use App\Entity\Ingredient;
use App\Entity\User;

class AppFixtures extends Fixture
{
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public function load(ObjectManager $manager): void
    {
        $categories = [
        'Entrées',
        'Plats',
        'Desserts',
        'Apéritifs',
        'Petits-déjeuners',
        'Accompagnements',
        'Boissons',
        'Goûters',
        'Sauces',
        'Soupes',
        'Salades',
        ];

        foreach ($categories as $categoryName) {
            $category = new Category();
            $category->setName($categoryName);

            $manager->persist($category);
        }

        $ingredients = [
            // Fruits
            'Pommes',
            'Poires',
            'Bananes',
            'Citrons',
            'Oranges',
            'Fraises',
            'Framboises',
            'Myrtilles',
            'Mangues',
            'Avocats',

            // Légumes
            'Tomates',
            'Carottes',
            'Pommes de terre',
            'Courgettes',
            'Aubergines',
            'Poivrons',
            'Concombres',
            'Brocolis',
            'Choux-fleurs',
            'Épinards',
            'Champignons',
            'Salades',
            'Poireaux',
            'Oignons',
            'Ail',
            'Échalotes',
            'Patates douces',

            // Viandes et poissons
            'Poulet',
            'Dinde',
            'Bœuf',
            'Porc',
            'Saumon',
            'Thon',
            'Cabillaud',
            'Crevettes',
            'Jambon',
            'Lardons',

            // Produits laitiers et œufs
            'Œufs',
            'Lait',
            'Beurre',
            'Crème fraîche',
            'Crème liquide',
            'Yaourt nature',
            'Fromage blanc',
            'Skyr',
            'Mascarpone',
            'Parmesan',
            'Emmental',
            'Mozzarella',
            'Feta',
            'Chèvre',

            // Féculents et légumineuses
            'Farine',
            'Maïzena',
            'Riz',
            'Pâtes',
            'Semoule',
            'Quinoa',
            'Lentilles',
            'Pois chiches',
            'Haricots rouges',
            'Flocons d’avoine',
            'Chapelure',

            // Épices, herbes et condiments
            'Sel',
            'Poivre',
            'Paprika',
            'Curry',
            'Cannelle',
            'Cumin',
            'Muscade',
            'Thym',
            'Romarin',
            'Basilic',
            'Persil',
            'Ciboulette',
            'Levure chimique',
            'Moutarde',
            'Vinaigre balsamique',
            'Sauce soja',
            'Miel',

            // Oléagineux et graines
            'Amandes',
            'Noix',
            'Noisettes',
            'Noix de cajou',
            'Graines de chia',
            'Graines de sésame',

            // Autres
            'Sucre',
            'Eau',
            'Huile d’olive',
            'Huile de tournesol',
            'Levure boulangère',
            'Chocolat noir',
            'Cacao en poudre',
            'Vanille',
        ];

        foreach ($ingredients as $ingredientName) {
            $ingredient = new Ingredient();
            $ingredient->setName($ingredientName);

            $manager->persist($ingredient);
        }

        $user = new User();
        $user->setUsername('lea');
        $user->setEmail('lea@pincee.fr');
        $hashedPassword = $this->passwordHasher->hashPassword($user, 'password');
        $user->setPassword($hashedPassword);

        $manager->persist($user);
        
        $manager->flush();
    }
}
