<?php

declare(strict_types=1);

namespace App\Repository\Interfaces;

use App\Entity\PasswordResetToken;

interface PasswordResetTokenRepositoryInterface
{
    public function getByTokenHash(string $tokenHash): ?PasswordResetToken;

    public function save(PasswordResetToken $token): void;

    public function remove(PasswordResetToken $token): void;
}
