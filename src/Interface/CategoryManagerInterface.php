<?php

namespace App\Interface;

use App\Entity\Category;

interface CategoryManagerInterface
{
    public function create(Category $category): void;

    public function delete(Category $category): void;
}