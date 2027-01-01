<?php

declare(strict_types=1);

namespace App\DTO;

use App\Entity\User;

final class UpdateAccountResponseDTO
{
    private function __construct(
        public readonly string $id,
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly ?string $phone,
    ) {
    }

    public static function fromUser(User $user): self
    {
        return new self(
            $user->getId()->toRfc4122(),
            $user->getFirstName(),
            $user->getLastName(),
            $user->getPhone(),
        );
    }
}