<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\Interfaces\PasswordResetTokenRepositoryInterface;
use App\Repository\Interfaces\UserRepositoryInterface;

final class PasswordResetService
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly PasswordResetTokenRepositoryInterface $tokens,
    ) {
    }
}
