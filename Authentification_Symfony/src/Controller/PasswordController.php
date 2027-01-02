<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\PasswordResetService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/v1/security/password')]
final class PasswordController
{
    public function __construct(
        private readonly PasswordResetService $passwordResetService,
    ) {
    }

    #[Route('/forgot', name: 'security_password_forgot', methods: ['POST'])]
    public function forgotPassword(Request $request): JsonResponse
    {
        try {
            $data = $request->toArray();
        } catch (\JsonException) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Invalid JSON request.',
                'data' => null,
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        $email = $data['email'] ?? null;

        if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return new JsonResponse([
                'success' => false,
                'message' => 'A valid email address is required.',
                'data' => null,
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        $this->passwordResetService->requestPasswordReset($email);

        return new JsonResponse([
            'success' => true,
            'message' => 'If the account exists, reset instructions have been sent',
            'data' => null,
        ], JsonResponse::HTTP_OK);
    }
}
