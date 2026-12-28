<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\Interfaces\UserRepositoryInterface;

final class RegistrationService
{
    public function __construct(private readonly UserRepositoryInterface $users)
    {
    }
}
