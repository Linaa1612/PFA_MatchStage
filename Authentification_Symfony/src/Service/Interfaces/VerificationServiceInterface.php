<?php

namespace App\Service\Interfaces;

use App\Entity\User;

interface VerificationServiceInterface
{
    public function sendRegistrationVerification(User $user): void;
}