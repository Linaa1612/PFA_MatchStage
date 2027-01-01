<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\Interfaces\TokenServiceInterface;
use JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class TokenController
{
    public function __construct(
        private readonly TokenServiceInterface $tokenService
    ) {
    }

    #[Route('/auth/token/revoke', name: 'auth_token_revoke', methods: ['POST'])]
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
            $this->tokenService->revokeRefreshToken($refreshToken);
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
}
