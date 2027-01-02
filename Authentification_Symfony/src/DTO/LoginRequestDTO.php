<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[Assert\Callback(callback: 'validateLogin')]
final class LoginRequestDTO
{
    #[Assert\Email(message: 'Veuillez fournir une adresse email valide.')]
    #[Assert\Length(max: 180)]
    public ?string $email = null;

    #[Assert\Length(max: 20)]
    #[Assert\Regex(
        pattern: '/^\+[1-9]\d{7,14}$/',
        message: 'Le numéro doit être au format international, exemple : +212600000000.'
    )]
    public ?string $phone = null;

    #[Assert\NotBlank(message: 'Le mot de passe est obligatoire.')]
    #[Assert\Length(max: 4096)]
    public ?string $password = null;

    /**
     * Vérifie que l'utilisateur fournit un seul identifiant.
     */
    public function validateLogin(ExecutionContextInterface $context): void
    {
        $emailProvided = $this->email !== null
            && trim($this->email) !== '';

        $phoneProvided = $this->phone !== null
            && trim($this->phone) !== '';

        if ($emailProvided === $phoneProvided) {
            $context->buildViolation(
                'Vous devez fournir un seul identifiant : email ou téléphone.'
            )
                ->atPath('email')
                ->addViolation();
        }
    }
}
