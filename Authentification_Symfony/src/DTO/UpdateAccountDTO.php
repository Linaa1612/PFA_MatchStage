<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class UpdateAccountDTO
{
    public function __construct(
        #[Assert\NotBlank(allowNull: true, normalizer: 'trim')]
        #[Assert\Length(max: 100)]
        public readonly ?string $firstName = null,

        #[Assert\NotBlank(allowNull: true, normalizer: 'trim')]
        #[Assert\Length(max: 100)]
        public readonly ?string $lastName = null,

        #[Assert\NotBlank(allowNull: true)]
        #[Assert\Regex(pattern: '/^\+?[0-9]{8,15}$/', message: 'Invalid phone number')]
        public readonly ?string $phone = null,
    ) {
    }
}