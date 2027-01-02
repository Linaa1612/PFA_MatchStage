<?php

declare(strict_types=1);

namespace App\Service\Interfaces;

use App\DTO\SetPasswordRequestDTO;

interface SetPasswordServiceInterface
{
    public function setPassword(
        string $userId,
        SetPasswordRequestDTO $dto
    ): void;
}