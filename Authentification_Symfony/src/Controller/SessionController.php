<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\Interfaces\SessionServiceInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class SessionController extends AbstractController
{
    public function __construct(
        private readonly SessionServiceInterface $sessionService
    ) {
    }

    #[Route('/api/v1/sessions', name: 'sessions_list', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $user = $this->getUser();

        if ($user === null) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Unauthenticated',
                'errors' => [],
            ], 401);
        }

        $sessions = $this->sessionService->getUserSessions($user);

        $data = array_map(
            fn ($session) => [
                'id' => (string) $session->getId(),
                'expiresAt' => $session->getExpiresAt()
                    ->setTimezone(new \DateTimeZone('UTC'))
                    ->format('Y-m-d\TH:i:s\Z'),
                'rememberMe' => false,
            ],
            $sessions
        );

        return new JsonResponse([
            'success' => true,
            'message' => 'Active sessions retrieved successfully',
            'data' => $data,
        ], 200);
    }

    #[Route('/api/v1/sessions/{id}', name: 'sessions_revoke_one', methods: ['DELETE'])]
    public function revoke(string $id): JsonResponse
    {
        $user = $this->getUser();

        if ($user === null) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Unauthenticated',
                'errors' => [],
            ], 401);
        }

        $revoked = $this->sessionService->revokeSession($user, $id);

        if (!$revoked) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Session not found or already revoked',
                'errors' => [],
            ], 404);
        }

        return new JsonResponse([
            'success' => true,
            'message' => 'Session revoked successfully',
            'data' => null,
        ], 200);
    }

    #[Route('/api/v1/sessions', name: 'sessions_revoke_all', methods: ['DELETE'])]
    public function revokeAll(): JsonResponse
    {
        $user = $this->getUser();

        if ($user === null) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Unauthenticated',
                'errors' => [],
            ], 401);
        }

        $this->sessionService->revokeAllSessions($user);

        return new JsonResponse([
            'success' => true,
            'message' => 'All sessions revoked successfully',
            'data' => null,
        ], 200);
    }
}
