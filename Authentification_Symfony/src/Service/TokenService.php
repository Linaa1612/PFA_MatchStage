<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\Interfaces\RefreshTokenRepositoryInterface;

final class TokenService
{
    public function __construct(private readonly RefreshTokenRepositoryInterface $tokens)
    {
    }
}
