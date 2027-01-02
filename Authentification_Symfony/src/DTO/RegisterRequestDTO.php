<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[Assert\Callback(callback: 'validateRegistration')]
final class RegisterRequestDTO
{
    #[Assert\NotBlank(message: 'Le prénom est obligatoire.')]
    #[Assert\Length(max: 100)]
    public ?string $firstName = null;

    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
    #[Assert\Length(max: 100)]
    public ?string $lastName = null;

    #[Assert\NotBlank(message: 'Le rôle est obligatoire.')]
    #[Assert\Choice(
        choices: ['STAGAIRE', 'ENTREPRISE'],
        message: 'Le rôle doit être STAGAIRE ou ENTREPRISE.'
    )]
    public ?string $role = null;

    #[Assert\Email(message: 'Veuillez fournir une adresse email valide.')]
    #[Assert\Length(max: 180)]
    public ?string $email = null;

    #[Assert\Length(max: 20)]
    #[Assert\Regex(
        pattern: '/^\+[1-9]\d{7,14}$/',
        message: 'Le numéro doit être au format international, exemple : +212600000000.'
    )]
    public ?string $phone = null;

    #[Assert\Length(max: 255)]
    public ?string $companyName = null;

    public function validateRegistration(
        ExecutionContextInterface $context
    ): void {
        $emailProvided = $this->email !== null
            && trim($this->email) !== '';

        $phoneProvided = $this->phone !== null
            && trim($this->phone) !== '';

        // Un seul canal de contact doit être fourni.
        if ($emailProvided === $phoneProvided) {
            $context->buildViolation(
                'Vous devez choisir un seul moyen de contact : email ou téléphone.'
            )
                ->atPath('email')
                ->addViolation();
        }

        // Le nom de l'entreprise est obligatoire pour une entreprise.
        if (
            $this->role === 'ENTREPRISE'
            && (
                $this->companyName === null
                || trim($this->companyName) === ''
            )
        ) {
            $context->buildViolation(
                'Le nom de l’entreprise est obligatoire.'
            )
                ->atPath('companyName')
                ->addViolation();
        }

        // Un étudiant ne doit pas envoyer un nom d'entreprise.
        if (
            $this->role === 'STAGAIRE'
            && $this->companyName !== null
            && trim($this->companyName) !== ''
        ) {
            $context->buildViolation(
                'Le nom de l’entreprise ne concerne pas un étudiant.'
            )
                ->atPath('companyName')
                ->addViolation();
        }
    }
}
