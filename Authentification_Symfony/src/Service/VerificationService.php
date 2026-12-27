<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\Interfaces\EmailVerificationTokenRepositoryInterface;
use App\Repository\Interfaces\PhoneVerificationTokenRepositoryInterface;

final class VerificationService
{
    public function __construct(
        private readonly EmailVerificationTokenRepositoryInterface $emailTokens,
        private readonly PhoneVerificationTokenRepositoryInterface $phoneTokens,
    ) {
    }
}
