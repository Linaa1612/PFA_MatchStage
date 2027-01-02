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
use App\DTO\UpdateAccountDTO;
use App\Exception\AccountValidationException;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use App\DTO\ChangePasswordDTO;
use App\Exception\InvalidCurrentPasswordException;
use App\DTO\ListUsersQueryDTO;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;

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
    #[Route('/me', name: 'api_users_update_me', methods: ['PATCH'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function updateMe(
        #[CurrentUser] AuthenticatedUser $user,
        #[MapRequestPayload(acceptFormat: 'json', validationFailedStatusCode: 400)] UpdateAccountDTO $dto,
    ): JsonResponse {
        try {
            $account = $this->accountService->updateAccount($user->getUserIdentifier(), $dto);
        } catch (AccountValidationException $e) {
            return new JsonResponse([
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => $e->errors,
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        if ($account === null) {
            return new JsonResponse([
                'success' => false,
                'message' => 'User not found',
                'errors' => [],
            ], JsonResponse::HTTP_NOT_FOUND);
        }

        return new JsonResponse([
            'success' => true,
            'message' => 'Account updated successfully',
            'data' => $account,
        ]);
    }
    #[Route('/me/password', name: 'api_users_change_password', methods: ['PATCH'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function changePassword(
        #[CurrentUser] AuthenticatedUser $user,
        #[MapRequestPayload(acceptFormat: 'json', validationFailedStatusCode: 400)] ChangePasswordDTO $dto,
    ): JsonResponse {
        try {
            $changed = $this->accountService->changePassword($user->getUserIdentifier(), $dto);
        } catch (InvalidCurrentPasswordException $e) {
            return new JsonResponse(['success' => false, 'message' => $e->getMessage(), 'errors' => []], JsonResponse::HTTP_BAD_REQUEST);
        }

        if (!$changed) {
            return new JsonResponse(['success' => false, 'message' => 'User not found', 'errors' => []], JsonResponse::HTTP_NOT_FOUND);
        }

        return new JsonResponse(['success' => true, 'message' => 'Password changed successfully', 'data' => null]);
    }
    #[Route('', name: 'api_users_list', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function list(
        #[MapQueryString(validationFailedStatusCode: 400)] ListUsersQueryDTO $query = new ListUsersQueryDTO(),
    ): JsonResponse {
        return new JsonResponse([
            'success' => true,
            'message' => 'Users retrieved successfully',
            'data' => $this->accountService->listUsers($query->page, $query->limit),
        ]);
    }
}