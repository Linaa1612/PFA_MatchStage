<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\CreateCompanyProfileDTO;
use App\Entity\CompanyProfile;
use App\Entity\User;
use App\Image\Interfaces\ImageUploaderInterface;
use App\Repository\Interfaces\CompanyProfileRepositoryInterface;
use App\Service\Interfaces\CompanyProfileServiceInterface;
use App\DTO\UpdateCompanyProfileDTO;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use DomainException;

final class CompanyProfileService implements CompanyProfileServiceInterface
{
    public function __construct(
        private readonly CompanyProfileRepositoryInterface $companyProfileRepository,
        private readonly ImageUploaderInterface $imageUploader
    ) {
    }

    public function createProfile(User $user,CreateCompanyProfileDTO $dto): CompanyProfile {
        $existingProfile = $this->companyProfileRepository->getByUserId(
            $user->getId()
        );

        if ($existingProfile !== null) {
            throw new DomainException('Company profile already exists.');
        }

        $profile = new CompanyProfile($user, $dto->companyName);

        if ($dto->logo !== null) {
            $logoPath = $this->imageUploader->upload(
                $dto->logo,
                dirname(__DIR__, 2) . '/var/uploads/companies'
            );

            $profile->setLogo($logoPath);
        }

        $profile
            ->setDescription($dto->description)
            ->setSector($dto->sector)
            ->setAddress($dto->address)
            ->setCity($dto->city)
            ->setWebsite($dto->website)
            ->setContactPhone($dto->contactPhone)
            ->setContactEmail($dto->contactEmail);

        $this->companyProfileRepository->save($profile);

        return $profile;
    }
    public function getProfile(User $user): ?CompanyProfile
    {
        return $this->companyProfileRepository->getByUserId(
            $user->getId()
        );
    }
    public function updateProfile(User $user,UpdateCompanyProfileDTO $dto): CompanyProfile {
        $profile = $this->companyProfileRepository->getByUserId(
            $user->getId()
        );

        if ($profile === null) {
            throw new DomainException('Company profile not found.');
        }

        $profile
            ->setCompanyName($dto->companyName ?? $profile->getCompanyName())
            ->setDescription($dto->description)
            ->setSector($dto->sector)
            ->setAddress($dto->address)
            ->setCity($dto->city)
            ->setWebsite($dto->website)
            ->setContactPhone($dto->contactPhone)
            ->setContactEmail($dto->contactEmail);

        $this->companyProfileRepository->save($profile);

        return $profile;
    }
    public function updateLogo(User $user,UploadedFile $logo): CompanyProfile {
        $profile = $this->companyProfileRepository->getByUserId(
            $user->getId()
        );

        if ($profile === null) {
            throw new DomainException('Company profile not found.');
        }

        $logoPath = $this->imageUploader->upload(
            $logo,
            dirname(__DIR__, 2) . '/var/uploads/companies'
        );

        $profile->setLogo($logoPath);

        $this->companyProfileRepository->save($profile);

        return $profile;
}
}