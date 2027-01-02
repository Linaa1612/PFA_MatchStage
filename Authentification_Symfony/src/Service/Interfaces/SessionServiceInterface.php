<?php

declare(strict_types=1);

namespace App\Service\Interfaces;

use App\Entity\User;

interface SessionServiceInterface
{
    public function getUserSessions(User $user): array;

    public function revokeSession(User $user, string $sessionId): bool;

    public function revokeAllSessions(User $user): void;
}