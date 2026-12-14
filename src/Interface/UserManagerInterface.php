<?php

namespace App\Interface;

use App\Entity\User;

interface UserManagerInterface
{
    public function delete(User $user): void;
}