<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\User;
use App\Repository\Interfaces\EmailVerificationTokenRepositoryInterface;
use App\Repository\Interfaces\PhoneVerificationTokenRepositoryInterface;
use App\Service\Interfaces\VerificationServiceInterface;

final class VerificationService implements VerificationServiceInterface
{
    public function __construct(
        private readonly EmailVerificationTokenRepositoryInterface $emailTokens,
        private readonly PhoneVerificationTokenRepositoryInterface $phoneTokens,
    ) {
    }

    public function sendRegistrationVerification(User $user): void
    {
        // L'implémentation sera ajoutée selon la méthode d'inscription :
        // EMAIL ou WHATSAPP.
    }
}