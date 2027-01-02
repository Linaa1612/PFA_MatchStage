<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\User;
use App\Enum\UserRole;
use Lexik\Bundle\JWTAuthenticationBundle\Encoder\HeaderAwareJWTEncoderInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Exception\JWTDecodeFailureException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Uid\Uuid;
use App\Service\Interfaces\TokenServiceInterface;

final class TokenService implements TokenServiceInterface
{
    public function __construct(
        private readonly HeaderAwareJWTEncoderInterface $jwtEncoder,

        #[Autowire('%env(JWT_ISSUER)%')]
        private readonly string $jwtIssuer,

        #[Autowire('%env(JWT_AUDIENCE)%')]
        private readonly string $jwtAudience,

        #[Autowire('%env(int:JWT_TTL)%')]
        private readonly int $tokenTtl,

        #[Autowire('%env(JWT_ACTIVE_KID)%')]
        private readonly string $activeKeyId
    ) {
    }

    /**
     * Génère un Access Token pour un utilisateur authentifié.
     *
     * Kanakhdo les informations nécessaires men User
     * bla ma ndakhlou des données personnelles f JWT.
     */
    public function generateAccessToken(User $user): string
    {
        $now = time();

        // Le payload contient uniquement les informations utiles.
        $payload = [
            'sub' => $user->getId()->toRfc4122(),   //Identifie user
            'iss' => $this->jwtIssuer,              //l'émetteur
            'aud' => $this->jwtAudience,            //destinataire
            'iat' => $now,                          //Date de création
            'exp' => $now + $this->tokenTtl,        //Date d'expiration
            'jti' => Uuid::v4()->toRfc4122(),       //Identifiant du token

            // Les rôles serviront pour les autorisations.
            'roles' => [
                $this->mapUserRole($user->getRole())
            ],
        ];

        // Ajouter le kid dans l'en-tête JOSE du JWT.
        // Haka les microservices y3erfo achmen clé publique yesta3mlo.
        return $this->jwtEncoder->encode($payload, [
            'kid' => $this->activeKeyId,
            'typ' => 'JWT',
        ]);
    }

    /**
     * Vérifie un Access Token et retourne ses claims.
     *
     * Ila kan token invalide ou expiré, kanrefdoh.
     */
    public function validateAccessToken(string $token): array
    {
        try {
            // Lexik vérifie la signature et les contraintes JWT.
            $payload = $this->jwtEncoder->decode($token);

        } catch (JWTDecodeFailureException $exception) {

            // Ma kanexposiwch les détails internes de l'exception.
            throw new \InvalidArgumentException(
                'Token invalide ou expiré.'
            );
        }

        // Vérifier la présence des claims obligatoires.
        $requiredClaims = ['sub', 'iss', 'aud', 'iat', 'exp', 'jti'];

        foreach ($requiredClaims as $claim) {
            if (!isset($payload[$claim])) {
                throw new \InvalidArgumentException(
                    'Claim JWT obligatoire manquant.'
                );
            }
        }

        // Vérifier l'identité du service émetteur.
        if ($payload['iss'] !== $this->jwtIssuer) {
            throw new \InvalidArgumentException(
                'Issuer JWT invalide.'
            );
        }

        // Vérifier que le token est destiné à notre plateforme.
        if (!in_array($this->jwtAudience, (array) $payload['aud'], true)) {
            throw new \InvalidArgumentException(
                'Audience JWT invalide.'
            );
        }

        // Vérifier les types des claims temporels.
        if (!is_int($payload['iat']) || !is_int($payload['exp'])) {
            throw new \InvalidArgumentException(
                'Claims temporels JWT invalides.'
            );
        }

        // Vérifier que le token n'est pas encore expiré.
        if ($payload['exp'] <= time()) {
            throw new \InvalidArgumentException(
                'Token expiré.'
            );
        }

        // Un token ne doit pas avoir été émis dans le futur.
        if ($payload['iat'] > time()) {
            throw new \InvalidArgumentException(
                'Date d emission JWT invalide.'
            );
        }

        // Vérifier que les identifiants ne sont pas vides.
        if (!is_string($payload['sub']) || $payload['sub'] === ''
            || !is_string($payload['jti']) || $payload['jti'] === '') {
            throw new \InvalidArgumentException(
                'Identifiants JWT invalides.'
            );
        }

        return $payload;
    }

    /**
     * Transforme notre enum métier en rôle Symfony.
     *
     * Kan7awlo les valeurs S/A/E l roles mafhoumin
     * f les microservices.
     */
    private function mapUserRole(UserRole $role): string
    {
        return match ($role) {
            UserRole::STAGAIRE => 'ROLE_STAGIAIRE',
            UserRole::ENTREPRISE => 'ROLE_ENTREPRISE',
            UserRole::ADMIN => 'ROLE_ADMIN',
        };
    }
}
