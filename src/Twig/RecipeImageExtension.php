<?php

namespace App\Twig;

use Symfony\Component\Asset\Packages;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Donne l'adresse d'une image de recette, qu'elle soit stockée en local
 * (développement) ou chez Cloudinary (production).
 */
class RecipeImageExtension extends AbstractExtension
{
    public function __construct(private readonly Packages $packages)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('recipe_image', $this->recipeImage(...)),
        ];
    }

    public function recipeImage(string $image): string
    {
        if (str_starts_with($image, 'https://')) {
            // Cloudinary : format et qualité adaptés au navigateur, largeur limitée
            return str_replace('/upload/', '/upload/f_auto,q_auto,w_1200,c_limit/', $image);
        }

        return $this->packages->getUrl('uploads/recipes/' . $image);
    }
}
