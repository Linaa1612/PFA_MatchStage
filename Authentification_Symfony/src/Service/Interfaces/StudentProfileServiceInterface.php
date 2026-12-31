<?php

declare(strict_types=1);//dis a php d'ustiliser mode strict pour les types

namespace App\Service\Interfaces;

use App\Entity\StudentProfile;
use App\Entity\User;

interface StudentProfileServiceInterface
{
    public function createProfile(User $user,?string $description,?string $photo): StudentProfile;
}