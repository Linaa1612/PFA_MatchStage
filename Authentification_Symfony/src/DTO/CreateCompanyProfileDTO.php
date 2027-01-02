<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\HttpFoundation\File\UploadedFile;

final class CreateCompanyProfileDTO
{
    public function __construct(
        public readonly string $companyName,
        public readonly ?UploadedFile $logo,
        public readonly ?string $description,
        public readonly ?string $sector,
        public readonly ?string $address,
        public readonly ?string $city,
        public readonly ?string $website,
        public readonly ?string $contactPhone,
        public readonly ?string $contactEmail
    ) {
    }
}