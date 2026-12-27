<?php

declare(strict_types=1);

namespace App\Enum;

enum AuthProvider: string
{
    case GOOGLE = 'GOOGLE';
    case GITHUB = 'GITHUB';
    case FACEBOOK = 'FACEBOOK';
    case APPLE = 'APPLE';
}
