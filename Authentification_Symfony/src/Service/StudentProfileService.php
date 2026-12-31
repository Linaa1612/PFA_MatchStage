<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\StudentProfile;
use App\Entity\User;
use App\Repository\Interfaces\StudentProfileRepositoryInterface;
use App\Service\Interfaces\StudentProfileServiceInterface;
use DomainException;

final class StudentProfileService implements StudentProfileServiceInterface
{
    public function __construct(private readonly StudentProfileRepositoryInterface $studentProfileRepository){
    }

    public function createProfile(User $user,?string $description,?string $photo): StudentProfile {
        if ($this->studentProfileRepository->getByUserId($user->getId()) !== null) {
            throw new DomainException('Student profile already exists.');
        }

        $profile = new StudentProfile($user, $description, $photo);

        $this->studentProfileRepository->save($profile);

        return $profile;
    }
}