<?php

declare(strict_types=1);

namespace App\DTO;

final class CreateStudentProfileDTO
{
    public function __construct(
        public readonly ?string $description,
        public readonly ?string $photo
    ) {
    }
}