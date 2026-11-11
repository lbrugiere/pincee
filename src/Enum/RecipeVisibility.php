<?php

namespace App\Enum;

enum RecipeVisibility: string
{
    case PUBLIC = 'public';
    case PRIVATE = 'private';
}