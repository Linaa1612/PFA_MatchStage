<?php

declare(strict_types=1);

namespace App\Service\Interfaces;

use App\DTO\ChangePasswordDTO;
use App\DTO\UpdateAccountDTO;
use App\DTO\UpdateAccountResponseDTO;
use App\DTO\UserResponseDTO;

interface AccountServiceInterface
{
    public function getAccount(string $userId): ?UserResponseDTO;

    public function updateAccount(string $userId, UpdateAccountDTO $dto): ?UpdateAccountResponseDTO;

    public function changePassword(string $userId, ChangePasswordDTO $dto): bool;
    public function listUsers(int $page, int $limit): array;
}