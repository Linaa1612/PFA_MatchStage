<?php

namespace App\Service\Interfaces;

interface InternalServiceAuthenticatorInterface
{
    /**
     * Vérifie l'authenticité d'un appel inter-services.
     */
    public function isAuthenticated(?string $providedToken): bool;
}