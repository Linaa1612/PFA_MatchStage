<?php

namespace App\Service;

use App\Repository\Interfaces\UserRepositoryInterface;
use Symfony\Component\Uid\Uuid;
use App\Service\Interfaces\AccountStatusServiceInterface;

final class AccountStatusService implements AccountStatusServiceInterface{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository
    ) {
    }

    /**
     * Retourne l'etat actuel d'un compte.
     *
     * Kan9elbo 3la utilisateur f MySQL bach
     * n3erfo wach active ola blocked.
     */
    public function getAccountStatus(string $userId): ?array
    {
        try {
            // Vérifier que l'identifiant reçu est un UUID valide.
            $uuid = Uuid::fromString($userId);
        } catch (\InvalidArgumentException) {
            return null;
        }

        // Rechercher l'utilisateur dans la base de données.
        $user = $this->userRepository->getById($uuid);

        // Retourner null si l'utilisateur n'existe pas.
        if ($user === null) {
            return null;
        }

        // Retourner uniquement les informations nécessaires.
        return [
            'active' => $user->isActive(),
            'blocked' => $user->isBlocked(),
        ];
    }
}
