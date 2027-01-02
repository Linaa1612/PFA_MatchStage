<?php

namespace App\EventListener;

use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTDecodedEvent;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class JWTDecodedListener
{
    public function __construct(
        #[Autowire('%env(JWT_ISSUER)%')]
        private readonly string $jwtIssuer,

        #[Autowire('%env(JWT_AUDIENCE)%')]
        private readonly string $jwtAudience
    ) {
    }

    /**
     * Vérifie les claims métier après le décodage cryptographique.
     *
     * Hna kanverifiw wach token صادر men service dyalna
     * w wach destiné l MatchStage.
     */
    public function onJWTDecoded(JWTDecodedEvent $event): void
    {
        $payload = $event->getPayload();

        // Vérifier la présence de tous les claims obligatoires.
        $requiredClaims = ['sub', 'iss', 'aud', 'iat', 'exp', 'jti'];

        foreach ($requiredClaims as $claim) {
            if (!isset($payload[$claim])) {
                $event->markAsInvalid();
                return;
            }
        }

        // Vérifier l'identité de l'émetteur.
        if ($payload['iss'] !== $this->jwtIssuer) {
            $event->markAsInvalid();
            return;
        }

        // Vérifier le destinataire du token.
        if (!in_array($this->jwtAudience, (array) $payload['aud'], true)) {
            $event->markAsInvalid();
            return;
        }

        // Vérifier le format des claims temporels.
        if (
            !is_int($payload['iat'])
            || !is_int($payload['exp'])
            || $payload['iat'] > time()
            || $payload['exp'] <= time()
        ) {
            $event->markAsInvalid();
            return;
        }

        // Vérifier les identifiants utilisateur et token.
        if (
            !is_string($payload['sub'])
            || $payload['sub'] === ''
            || !is_string($payload['jti'])
            || $payload['jti'] === ''
        ) {
            $event->markAsInvalid();
        }
    }
}
