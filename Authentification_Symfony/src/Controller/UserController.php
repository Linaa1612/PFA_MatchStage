<?php

declare(strict_types=1);

namespace App\Controller;

use App\Security\AuthenticatedUser;
use App\Service\Interfaces\AccountServiceInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[AsController]
#[Route('/api/v1/users')]
final class UserController
{
    public function __construct(
        private readonly AccountServiceInterface $accountService,
    ) {
    }

    #[Route('/me', name: 'api_users_me', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function me(#[CurrentUser] AuthenticatedUser $user): JsonResponse
    {
        $account = $this->accountService->getAccount($user->getUserIdentifier());

        if ($account === null) {
            return new JsonResponse([
                'success' => false,
                'message' => 'User not found',
                'errors' => [],
            ], JsonResponse::HTTP_NOT_FOUND);
        }

        return new JsonResponse([
            'success' => true,
            'message' => 'Account retrieved successfully',
            'data' => $account,
        ]);
    }
}