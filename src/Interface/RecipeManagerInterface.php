<?php

namespace App\Interface;

use App\Entity\Recipe;
use App\Entity\User;
use Symfony\Component\HttpFoundation\File\UploadedFile;

interface RecipeManagerInterface
{
    public function create( Recipe $recipe, User $author, ?UploadedFile $imageFile ): void;
}