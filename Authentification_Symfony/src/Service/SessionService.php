<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\User;
use App\Repository\Interfaces\RefreshTokenRepositoryInterface;
use App\Service\Interfaces\SessionServiceInterface;
use DateTimeImmutable;

final class SessionService implements SessionServiceInterface
{
    public function __construct(
        private readonly RefreshTokenRepositoryInterface $tokens
    ) {
    }
    
    //retourne less sessions encore actives
    public function getUserSessions(User $user): array
    {
        $sessions = $this->tokens->getAllByUser($user);
        $now = new DateTimeImmutable();

        return array_values(array_filter(
            $sessions,
            fn ($session) =>
                $session->getRevokedAt() === null
                && $session->getExpiresAt() > $now
        ));
    }
    
    //revoque une session precise
    public function revokeSession(User $user, string $sessionId): bool
    {
        foreach ($this->tokens->getAllByUser($user) as $session) {
            if ((string) $session->getId() === $sessionId) {
                if (
                    $session->getRevokedAt() !== null
                    || $session->getExpiresAt() <= new DateTimeImmutable()
                ) {
                    return false;
                }

                $session->revoke();
                $this->tokens->save($session);

                return true;
            }
        }

        return false;
    }
 
    //revoque toutes les sessions actives de l'utulisateur
    public function revokeAllSessions(User $user): void
    {
        foreach ($this->getUserSessions($user) as $session) {
            $session->revoke();
            $this->tokens->save($session);
        }
    }
}
