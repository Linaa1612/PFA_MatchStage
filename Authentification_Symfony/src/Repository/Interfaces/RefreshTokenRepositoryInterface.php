<?php

declare(strict_types=1);

namespace App\Repository\Interfaces;

use App\Entity\RefreshToken;
use App\Entity\User;

interface RefreshTokenRepositoryInterface
{
    public function getByTokenHash(string $tokenHash): ?RefreshToken;

    public function save(RefreshToken $token): void;

    public function remove(RefreshToken $token): void;

    public function getAllByUser(User $user): array;
    public function getByTokenHashForUpdate(string $tokenHash): ?RefreshToken;
}
