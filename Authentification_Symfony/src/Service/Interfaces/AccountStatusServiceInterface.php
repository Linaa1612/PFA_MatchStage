<?php

namespace App\Service\Interfaces;

interface AccountStatusServiceInterface
{
    /**
     * Retourne l'état actuel d'un compte.
     *
     * @return array{active: bool, blocked: bool}|null
     */
    public function getAccountStatus(string $userId): ?array;
}