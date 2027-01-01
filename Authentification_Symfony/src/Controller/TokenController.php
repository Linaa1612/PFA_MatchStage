<?php

namespace App\Controller;

use App\Service\TokenService;
use Lexik\Bundle\JWTAuthenticationBundle\Exception\JWTDecodeFailureException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class TokenController
{
    public function __construct(
        private readonly TokenService $tokenService
    ) {
    }

    /**
     * Vérifie la validité d'un Access Token.
     *
     * Kanakhdo token men Authorization header,
     * kan3ayto TokenService bach yverifi signature w claims.
     */
    #[Route(
        '/api/v1/token/validate',
        name: 'api_v1_token_validate',
        methods: ['POST']
    )]
    public function validate(Request $request): JsonResponse
    {
        // Récupérer le token envoyé dans l'en-tête HTTP.
        $authorizationHeader = $request->headers->get('Authorization');

        // Vérifier que le format Bearer est respecté.
        if (
            !is_string($authorizationHeader)
            || !preg_match('/^Bearer\s+(.+)$/i', trim($authorizationHeader), $matches)
        ) {
            return new JsonResponse([
                'success' => false,
                'message' => 'En-tête Authorization manquant ou invalide.',
            ], JsonResponse::HTTP_UNAUTHORIZED);
        }

        $token = trim($matches[1]);

        try {
            // Déléguer toute la validation au service métier.
            $payload = $this->tokenService->validateAccessToken($token);

            return new JsonResponse([
                'success' => true,
                'message' => 'Token valide.',
                'data' => [
                    'user_id' => $payload['sub'],
                    'roles' => $payload['roles'] ?? [],
                    'expires_at' => $payload['exp'],
                ],
            ], JsonResponse::HTTP_OK);

        } catch (\InvalidArgumentException | JWTDecodeFailureException $exception) {

            // Ma kan3tiwch détails techniques l client.
            return new JsonResponse([
                'success' => false,
                'message' => 'Token invalide ou expiré.',
            ], JsonResponse::HTTP_UNAUTHORIZED);
        }
    }
}
