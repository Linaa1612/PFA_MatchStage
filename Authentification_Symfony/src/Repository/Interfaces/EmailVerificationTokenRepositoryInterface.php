<?php

declare(strict_types=1);

namespace App\Repository\Interfaces;

use App\Entity\EmailVerificationToken;

interface EmailVerificationTokenRepositoryInterface
{
    public function getByTokenHash(string $tokenHash): ?EmailVerificationToken;

    public function save(EmailVerificationToken $token): void;

    public function remove(EmailVerificationToken $token): void;
}
