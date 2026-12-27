<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\Interfaces\UserRepositoryInterface;

final class AuthenticationService
{
    public function __construct(private readonly UserRepositoryInterface $users)
    {
    }
}
