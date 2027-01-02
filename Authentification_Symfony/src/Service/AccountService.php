<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\UpdateAccountDTO;
use App\DTO\UpdateAccountResponseDTO;
use App\DTO\UserResponseDTO;
use App\Exception\AccountValidationException;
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

    public function updateAccount(string $userId, UpdateAccountDTO $dto): ?UpdateAccountResponseDTO
    {
        $user = $this->userRepository->getById(Uuid::fromString($userId));

        if ($user === null) {
            return null;
        }

        if ($dto->phone !== null) {
            $owner = $this->userRepository->getByPhone($dto->phone);

            if ($owner !== null && !$owner->getId()->equals($user->getId())) {
                throw new AccountValidationException(['phone' => 'Phone number already exists']);
            }

            $user->setPhone($dto->phone);
        }

        if ($dto->firstName !== null) {
            $user->setFirstName(trim($dto->firstName));
        }

        if ($dto->lastName !== null) {
            $user->setLastName(trim($dto->lastName));
        }

        $this->userRepository->save($user);

        return UpdateAccountResponseDTO::fromUser($user);
    }
}