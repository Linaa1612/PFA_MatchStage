<?php

declare(strict_types=1);

namespace App\DTO;

use App\Entity\User;

final class AdminUserResponseDTO
{
    private function __construct(
        public readonly string $id,
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly ?string $email,
        public readonly ?string $phone,
        public readonly string $role,
        public readonly bool $isActive,
        public readonly bool $isBlocked,
        public readonly bool $emailVerified,
        public readonly bool $phoneVerified,
        public readonly string $createdAt,
    ) {
    }

    public static function fromUser(User $user): self
    {
        return new self(
            $user->getId()->toRfc4122(),
            $user->getFirstName(),
            $user->getLastName(),
            $user->getEmail(),
            $user->getPhone(),
            $user->getRole()->value,
            $user->isActive(),
            $user->isBlocked(),
            $user->isEmailVerified(),
            $user->isPhoneVerified(),
            $user->getCreatedAt()->format(\DATE_ATOM),
        );
    }
}