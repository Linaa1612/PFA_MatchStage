<?php

declare(strict_types=1);

namespace App\Service\Interfaces;

use App\DTO\UserResponseDTO;

interface AccountServiceInterface
{
    public function getAccount(string $userId): ?UserResponseDTO;
}