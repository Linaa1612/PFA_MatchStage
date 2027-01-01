<?php

declare(strict_types=1);

namespace App\Exception;

final class AccountValidationException extends \RuntimeException
{
    public function __construct(public readonly array $errors)
    {
        parent::__construct('Invalid account information');
    }
}