<?php

declare(strict_types=1);

namespace App\Repository\Interfaces;

use App\Entity\PhoneVerificationToken;

interface PhoneVerificationTokenRepositoryInterface
{
    public function getByTokenHash(string $tokenHash): ?PhoneVerificationToken;

    public function save(PhoneVerificationToken $token): void;

    public function remove(PhoneVerificationToken $token): void;
}
