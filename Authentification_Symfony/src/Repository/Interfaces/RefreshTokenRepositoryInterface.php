<?php

declare(strict_types=1);

namespace App\Repository\Interfaces;

use App\Entity\RefreshToken;

interface RefreshTokenRepositoryInterface
{
    public function getByTokenHash(string $tokenHash): ?RefreshToken;

    public function save(RefreshToken $token): void;

    public function remove(RefreshToken $token): void;
}
