<?php

declare(strict_types=1);//dis a php d'ustiliser mode strict pour les types

namespace App\Service\Interfaces;

use App\Entity\StudentProfile;
use App\Entity\User;
use Symfony\Component\HttpFoundation\File\UploadedFile;

interface StudentProfileServiceInterface
{
    public function createProfile(User $user,?string $description,?UploadedFile $photo): StudentProfile;
    public function getProfile(User $user): ?StudentProfile;
    public function updateDescription(User $user,string $description): StudentProfile;
    public function updatePhoto(User $user,UploadedFile $photo): StudentProfile;
}