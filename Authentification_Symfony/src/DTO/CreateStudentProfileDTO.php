<?php

declare(strict_types=1);

namespace App\DTO;
use Symfony\Component\HttpFoundation\File\UploadedFile;
final class CreateStudentProfileDTO
{
    public function __construct(
        public readonly ?string $description,
        public readonly ?UploadedFile $photo
    ) {
    }
}