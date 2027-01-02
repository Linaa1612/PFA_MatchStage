<?php

namespace App\Controller;

use App\Service\Interfaces\TokenServiceInterface;
use App\Service\Interfaces\RefreshTokenServiceInterface;
use JsonException;
use Lexik\Bundle\JWTAuthenticationBundle\Exception\JWTDecodeFailureException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class TokenController
{
    public function __construct(
        private readonly TokenServiceInterface $tokenService,
        private readonly RefreshTokenServiceInterface $refreshTokenService
    ) {
    }

    #[Route('/api/v1/auth/token/revoke', name: 'auth_token_revoke', methods: ['POST'])]
    public function revoke(Request $request): JsonResponse
    {
        try {
            $data = $request->toArray();
        } catch (JsonException) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Invalid JSON request',
                'errors' => [],
            ], 400);
        }

        $refreshToken = $data['refreshToken'] ?? null;

        if (!is_string($refreshToken) || $refreshToken === '') {
            return new JsonResponse([
                'success' => false,
                'message' => 'Refresh token is required',
                'errors' => [],
            ], 400);
        }

        try {
            $this->refreshTokenService->revokeRefreshToken($refreshToken);
        } catch (\RuntimeException) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Refresh token expired or invalid',
                'errors' => [],
            ], 401);
        }

        return new JsonResponse([
            'success' => true,
            'message' => 'Refresh token revoked successfully',
            'data' => null,
        ], 200);
    }

  #[Route('/api/v1/auth/token/refresh', name: 'auth_token_refresh', methods: ['POST'])]
 public function refresh(Request $request): JsonResponse
    {
        try {
            $data = $request->toArray();
        } catch (JsonException) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Invalid JSON request',
                'errors' => [],
            ], 400);
        }

        $refreshToken = $data['refreshToken'] ?? null;

        if (!is_string($refreshToken) || $refreshToken === '') {
            return new JsonResponse([
                'success' => false,
                'message' => 'Refresh token is required',
                'errors' => [],
            ], 400);
        }

        try {
            $tokens = $this->refreshTokenService->refreshTokens($refreshToken);
        } catch (\RuntimeException) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Refresh token expired or invalid',
                'errors' => [],
            ], 401);
        }

        return new JsonResponse([
            'success' => true,
            'message' => 'Tokens refreshed successfully',
            'data' => $tokens,
        ], 200);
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
