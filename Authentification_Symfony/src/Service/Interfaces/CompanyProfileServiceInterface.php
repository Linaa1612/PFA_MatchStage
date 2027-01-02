<?php

declare(strict_types=1);

namespace App\Service\Interfaces;

use App\DTO\CreateCompanyProfileDTO;
use App\Entity\CompanyProfile;
use App\Entity\User;
use App\DTO\UpdateCompanyProfileDTO;

interface CompanyProfileServiceInterface
{
    public function createProfile(User $user,CreateCompanyProfileDTO $dto): CompanyProfile;
    public function getProfile(User $user): ?CompanyProfile;
    public function updateProfile(User $user,UpdateCompanyProfileDTO $dto): CompanyProfile;
}