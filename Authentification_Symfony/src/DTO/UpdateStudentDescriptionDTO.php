<?php

declare(strict_types=1);

namespace App\DTO;

final class UpdateStudentDescriptionDTO
{
    public function __construct(
        public readonly string $description
    ) {
    }
}