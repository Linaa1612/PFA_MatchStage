<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\Interfaces\OAuthAccountRepositoryInterface;
use App\Repository\Interfaces\UserRepositoryInterface;

final class OAuthService
{
    public function __construct(
        private readonly OAuthAccountRepositoryInterface $accounts,
        private readonly UserRepositoryInterface $users,
    ) {
        
      }
}
