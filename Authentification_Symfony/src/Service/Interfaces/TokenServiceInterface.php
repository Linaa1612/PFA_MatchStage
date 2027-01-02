<?php

declare(strict_types=1);

namespace App\Service\Interfaces;

use App\Entity\User;

interface TokenServiceInterface
{
    /**
     * Génère un Access Token pour un utilisateur authentifié.
     */
    public function generateAccessToken(User $user): string;

    /**
     * Vérifie un Access Token et retourne ses claims.
     */
    public function validateAccessToken(string $token): array;
}
