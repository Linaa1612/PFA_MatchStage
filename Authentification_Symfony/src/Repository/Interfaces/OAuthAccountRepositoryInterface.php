<?php

declare(strict_types=1);

namespace App\Repository\Interfaces;

use App\Entity\OAuthAccount;
use App\Enum\AuthProvider;

interface OAuthAccountRepositoryInterface
{
    public function getByProviderAccount(AuthProvider $provider, string $providerUserId): ?OAuthAccount;

    public function save(OAuthAccount $account): void;

    public function remove(OAuthAccount $account): void;
}
