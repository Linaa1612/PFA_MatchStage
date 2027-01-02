<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\RefreshToken;
use App\Entity\User;
use App\Repository\Interfaces\RefreshTokenRepositoryInterface;
use App\Service\Interfaces\RefreshTokenServiceInterface;
use App\Service\Interfaces\TokenServiceInterface;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use RuntimeException;
use Throwable;

final class RefreshTokenService implements RefreshTokenServiceInterface
{
    public function __construct(
        private readonly RefreshTokenRepositoryInterface $tokens,
        private readonly TokenServiceInterface $tokenService,
        private readonly EntityManagerInterface $entityManager
    ) {
    }

    public function generateRefreshToken(User $user): string
    {
        $plainToken = bin2hex(random_bytes(64));

        $refreshToken = new RefreshToken(
            $user,
            hash('sha256', $plainToken),
            new DateTimeImmutable('+7 days')
        );

        $this->tokens->save($refreshToken);

        return $plainToken;
    }

    

    public function validateRefreshToken(string $plainToken): ?RefreshToken
    {
        $tokenHash = hash('sha256', $plainToken);
        $refreshToken = $this->tokens->getByTokenHash($tokenHash);

        if (
            $refreshToken === null
            || $refreshToken->getRevokedAt() !== null
            || $refreshToken->getExpiresAt() <= new DateTimeImmutable()
        ) {
            return null;
        }

        return $refreshToken;
    }

    public function revokeRefreshToken(string $plainToken): void
    {
        $refreshToken = $this->validateRefreshToken($plainToken);

        if ($refreshToken === null) {
            throw new RuntimeException('Refresh token expired or invalid.');
        }

        $refreshToken->revoke();
        $this->tokens->save($refreshToken);
    }

    public function refreshTokens(string $plainToken): array
    {
        $connection = $this->entityManager->getConnection();
        $connection->beginTransaction();

        try {
            $tokenHash = hash('sha256', $plainToken);

            $oldRefreshToken = $this->tokens->getByTokenHashForUpdate($tokenHash);

            if (
                $oldRefreshToken === null
                || $oldRefreshToken->getRevokedAt() !== null
                || $oldRefreshToken->getExpiresAt() <= new DateTimeImmutable()
            ) {
                throw new RuntimeException('Refresh token expired or invalid.');
            }

            $user = $oldRefreshToken->getUser();

            $oldRefreshToken->revoke();
            $this->tokens->save($oldRefreshToken);

            $newAccessToken = $this->tokenService->generateAccessToken($user);
            $newRefreshToken = $this->generateRefreshToken($user);

            $connection->commit();

            return [
                'accessToken' => $newAccessToken,
                'refreshToken' => $newRefreshToken,
            ];
        } catch (Throwable $exception) {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }

            throw $exception;
        }
    }
}
