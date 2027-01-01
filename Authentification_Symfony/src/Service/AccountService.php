<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\UserResponseDTO;
use App\Repository\Interfaces\UserRepositoryInterface;
use App\Service\Interfaces\AccountServiceInterface;
use Symfony\Component\Uid\Uuid;

final class AccountService implements AccountServiceInterface
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
    ) {
    }

    public function getAccount(string $userId): ?UserResponseDTO
    {
        $user = $this->userRepository->getById(Uuid::fromString($userId));

        return $user === null ? null : UserResponseDTO::fromUser($user);
    }
}