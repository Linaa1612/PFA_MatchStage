<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\ChangePasswordDTO;
use App\DTO\UpdateAccountDTO;
use App\DTO\UpdateAccountResponseDTO;
use App\DTO\UserResponseDTO;
use App\Entity\User;
use App\Exception\AccountValidationException;
use App\Exception\InvalidCurrentPasswordException;
use App\Repository\Interfaces\UserRepositoryInterface;
use App\Service\Interfaces\AccountServiceInterface;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\Uid\Uuid;
use App\DTO\AdminUserResponseDTO;

final class AccountService implements AccountServiceInterface
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly PasswordHasherFactoryInterface $hasherFactory,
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

    public function changePassword(string $userId, ChangePasswordDTO $dto): bool
    {
        $user = $this->userRepository->getById(Uuid::fromString($userId));

        if ($user === null) {
            return false;
        }

        $hasher = $this->hasherFactory->getPasswordHasher(User::class);
        $hash = $user->getPasswordHash();

        // An account without a password (OAuth) has no current password to check.
        if ($hash === null || !$hasher->verify($hash, (string) $dto->currentPassword)) {
            throw new InvalidCurrentPasswordException();
        }

        $user->setPasswordHash($hasher->hash((string) $dto->newPassword));
        $this->userRepository->save($user);

        return true;
    }
    public function listUsers(int $page, int $limit): array
    {
        return [
            'items' => array_map(AdminUserResponseDTO::fromUser(...), $this->userRepository->getPage($page, $limit)),
            'page' => $page,
            'limit' => $limit,
            'total' => $this->userRepository->countAll(),
        ];
    }
}