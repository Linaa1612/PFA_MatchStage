<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\RefreshToken;
use App\Entity\User;
use App\Repository\Interfaces\RefreshTokenRepositoryInterface;
use App\Service\Interfaces\TokenServiceInterface;
use DateTimeImmutable;
use RuntimeException;

final class TokenService implements TokenServiceInterface
{
    public function __construct(
        private readonly RefreshTokenRepositoryInterface $tokens
    ) {
    }

    /**
     * Génère et enregistre un Refresh Token.
     */
    public function generateRefreshToken(User $user): string
    {
        $plainToken = bin2hex(random_bytes(64));

        $tokenHash = hash('sha256', $plainToken);

        $expiresAt = new DateTimeImmutable('+7 days');

        $refreshToken = new RefreshToken(
            $user,
            $tokenHash,
            $expiresAt
        );

        $this->tokens->save($refreshToken);

        return $plainToken;
    }

    /**
     * Vérifie si un Refresh Token est valide.
     */
    public function validateRefreshToken(string $plainToken): ?RefreshToken
    {
        $tokenHash = hash('sha256', $plainToken);

        $refreshToken = $this->tokens->getByTokenHash($tokenHash);

        if ($refreshToken === null) {
            return null;
        }

        if ($refreshToken->getRevokedAt() !== null) {
            return null;
        }

        if ($refreshToken->getExpiresAt() <= new DateTimeImmutable()) {
            return null;
        }

        return $refreshToken;
    }

    /**
     * Révoque un Refresh Token.
     */
    public function revokeRefreshToken(string $plainToken): void
    {
        $refreshToken = $this->validateRefreshToken($plainToken);

        if ($refreshToken === null) {
            throw new RuntimeException('Refresh token expired or invalid.');
        }

        $refreshToken->revoke();

        $this->tokens->save($refreshToken);
    }
}
