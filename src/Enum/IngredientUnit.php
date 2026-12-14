<?php

namespace App\Enum;

enum IngredientUnit: string
{
    case GRAM = 'g';
    case KILOGRAM = 'kg';
    case MILLILITER = 'ml';
    case CENTILITER = 'cl';
    case LITER = 'L';
    case TEASPOON = 'c. à café';
    case TABLESPOON = 'c. à soupe';
    case PIECE = 'pièce';
    case PINCH = 'pincée';
    case SLICE = 'tranche';
    case CLOVE = 'gousse';
    case TO_TASTE = 'au goût';
}
