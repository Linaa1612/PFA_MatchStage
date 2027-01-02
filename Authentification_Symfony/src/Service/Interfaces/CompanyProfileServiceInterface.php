<?php

declare(strict_types=1);

namespace App\Service\Interfaces;

use App\DTO\CreateCompanyProfileDTO;
use App\Entity\CompanyProfile;
use App\Entity\User;
use App\DTO\UpdateCompanyProfileDTO;
use Symfony\Component\HttpFoundation\File\UploadedFile;
interface CompanyProfileServiceInterface
{
    public function createProfile(User $user,CreateCompanyProfileDTO $dto): CompanyProfile;
    public function getProfile(User $user): ?CompanyProfile;
    public function updateProfile(User $user,UpdateCompanyProfileDTO $dto): CompanyProfile;
    public function updateLogo(User $user,UploadedFile $logo): CompanyProfile;
}