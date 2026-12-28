<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\CompanyProfile;
use App\Entity\StudentProfile;
use App\Enum\UserRole;
use App\Repository\Interfaces\CompanyProfileRepositoryInterface;
use App\Repository\Interfaces\StudentProfileRepositoryInterface;
use InvalidArgumentException;

final class ProfileManagementService
{
    public function __construct(
        private readonly StudentProfileRepositoryInterface $studentProfiles,
        private readonly CompanyProfileRepositoryInterface $companyProfiles,
    ) {
    }

    public function saveStudentProfile(StudentProfile $profile): void
    {
        $user = $profile->getUser();

        if ($user->getRole() !== UserRole::STAGAIRE) {
            throw new InvalidArgumentException('Only student users can have a student profile.');
        }

        if ($user->getCompanyProfile() !== null || $this->companyProfiles->getByUserId($user->getId()) !== null) {
            throw new InvalidArgumentException('A user cannot have both a student and a company profile.');
        }

        $this->studentProfiles->save($profile);
    }

    public function saveCompanyProfile(CompanyProfile $profile): void
    {
        $user = $profile->getUser();

        if ($user->getRole() !== UserRole::ENTREPRISE) {
            throw new InvalidArgumentException('Only company users can have a company profile.');
        }

        if ($user->getStudentProfile() !== null || $this->studentProfiles->getByUserId($user->getId()) !== null) {
            throw new InvalidArgumentException('A user cannot have both a student and a company profile.');
        }

        $this->companyProfiles->save($profile);
    }
}
