<?php

declare(strict_types=1);

namespace App\Service\Interfaces;

use App\Entity\User;
use App\Entity\RefreshToken;

interface TokenServiceInterface
{
    public function generateRefreshToken(User $user): string;

    public function validateRefreshToken(string $plainToken): ?RefreshToken;

    public function revokeRefreshToken(string $plainToken): void;
}
