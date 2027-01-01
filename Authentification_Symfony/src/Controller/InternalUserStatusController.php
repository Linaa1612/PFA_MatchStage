<?php

namespace App\Controller;

use App\Service\AccountStatusService;
use App\Service\InternalServiceAuthenticator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class InternalUserStatusController
{
    public function __construct(
        private readonly InternalServiceAuthenticator $serviceAuthenticator,
        private readonly AccountStatusService $accountStatusService
    ) {
    }

    /**
     * Vérifie l'etat actuel d'un utilisateur pour les microservices.
     *
     * Had route interne, ma khasch client externe ysta3melha.
     */
    #[Route(
        '/internal/v1/users/status',
        name: 'internal_user_status',
        methods: ['POST']
    )]
    public function checkStatus(Request $request): JsonResponse
    {
        // Vérifier le secret technique du microservice appelant.
        $serviceToken = $request->headers->get('X-Service-Token');

        if (!$this->serviceAuthenticator->isAuthenticated($serviceToken)) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Accès non autorisé.',
            ], JsonResponse::HTTP_UNAUTHORIZED);
        }

        // Décoder le contenu JSON de la requête.
        try {
            $data = $request->toArray();
        } catch (\JsonException) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Format JSON invalide.',
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        // Vérifier la présence de l'identifiant utilisateur.
        $userId = $data['user_id'] ?? null;

        if (!is_string($userId) || $userId === '') {
            return new JsonResponse([
                'success' => false,
                'message' => 'Identifiant utilisateur obligatoire.',
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        // Déléguer la recherche au service métier.
        $status = $this->accountStatusService->getAccountStatus($userId);

        // Un utilisateur inexistant ne peut pas être autorisé.
        if ($status === null) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Utilisateur introuvable.',
            ], JsonResponse::HTTP_NOT_FOUND);
        }

        return new JsonResponse([
            'success' => true,
            'data' => $status,
        ], JsonResponse::HTTP_OK);
    }
}
