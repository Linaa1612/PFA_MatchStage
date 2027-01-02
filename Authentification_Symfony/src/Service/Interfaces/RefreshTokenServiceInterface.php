<?php

declare(strict_types=1);

namespace App\Service\Interfaces;

use App\Entity\RefreshToken;
use App\Entity\User;

interface RefreshTokenServiceInterface
{
    public function generateRefreshToken(User $user): string;

    public function validateRefreshToken(string $plainToken): ?RefreshToken;

    public function revokeRefreshToken(string $plainToken): void;

    public function refreshTokens(string $plainToken): array;
}