<?php

declare(strict_types=1);

namespace App\Service\Interfaces;

use App\DTO\LoginRequestDTO;

interface LoginServiceInterface
{
    
    public function login(LoginRequestDTO $dto): string;
}
