<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class SetPasswordRequestDTO
{
    #[Assert\NotBlank(message: 'Le mot de passe est obligatoire.')]
    #[Assert\Length(
        min: 12,
        max: 4096,
        minMessage: 'Le mot de passe doit contenir au moins 12 caractères.'
    )]
    public ?string $password = null;

    #[Assert\NotBlank(message: 'La confirmation du mot de passe est obligatoire.')]
    public ?string $passwordConfirmation = null;
}
