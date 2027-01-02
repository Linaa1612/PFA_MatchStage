<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class ChangePasswordDTO
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 4096)]
        public readonly ?string $currentPassword = null,

        #[Assert\NotBlank]
        #[Assert\Length(min: 12, max: 4096)]
        public readonly ?string $newPassword = null,
    ) {
    }
}