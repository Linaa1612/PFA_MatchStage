<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use App\Service\Interfaces\InternalServiceAuthenticatorInterface;

final class InternalServiceAuthenticator implements InternalServiceAuthenticatorInterface{
    public function __construct(
        #[Autowire('%env(MATCHSTAGE_INTERNAL_API_KEY)%')]
        private readonly string $internalApiKey
    ) {
    }

    /**
     * Vérifie l'authenticité d'un appel inter-services.
     *
     * Kanverifiw wach le microservice 3ando secret s7i7.
     */
    public function isAuthenticated(?string $providedToken): bool
    {
        // Un secret vide ou absent ne doit jamais être accepté.
        if (
            $providedToken === null
            || $providedToken === ''
            || $this->internalApiKey === ''
        ) {
            return false;
        }

        // Comparaison securisee contre les attaques temporelles.
        return hash_equals($this->internalApiKey, $providedToken);
    }
}
