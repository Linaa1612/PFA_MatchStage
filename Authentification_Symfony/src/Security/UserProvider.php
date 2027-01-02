<?php

namespace App\Security;

use App\Enum\UserRole;
use App\Repository\Interfaces\UserRepositoryInterface;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;
use Symfony\Component\Uid\Uuid;

final class UserProvider implements UserProviderInterface
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository
    ) {
    }

    /**
     * Recherche l'utilisateur par son UUID.
     *
     * Kanverifiw l compte f database f kol requete protégée
     * bach ila tblocka, ma yb9ach y9der ywecel.
     */
    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        try {
            // Vérifier que l'identifiant est un UUID valide.
            $userId = Uuid::fromString($identifier);
        } catch (\InvalidArgumentException) {
            throw new UserNotFoundException('Utilisateur introuvable.');
        }

        // Chercher l'utilisateur avec le repository existant.
        $user = $this->userRepository->getById($userId);

        // Refuser les comptes inexistants, désactivés ou bloqués.
        if (
            $user === null
            || !$user->isActive()
            || $user->isBlocked()
        ) {
            throw new UserNotFoundException(
                'Utilisateur introuvable ou indisponible.'
            );
        }

        // Transformer notre enum métier en rôle Symfony.
        $role = match ($user->getRole()) {
            UserRole::STAGAIRE => 'ROLE_STAGIAIRE',
            UserRole::ENTREPRISE => 'ROLE_ENTREPRISE',
            UserRole::ADMIN => 'ROLE_ADMIN',
        };

        // Retourner un objet compatible avec Symfony Security.
        return new AuthenticatedUser(
            $userId->toRfc4122(),
            [$role]
        );
    }

    /**
     * Recharge l'utilisateur si Symfony le demande.
     *
     * Kan3awdo nverifiw l compte men database.
     */
    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof AuthenticatedUser) {
            throw new UnsupportedUserException(
                'Type utilisateur non supporté.'
            );
        }

        return $this->loadUserByIdentifier(
            $user->getUserIdentifier()
        );
    }

    /**
     * Indique le type d'utilisateur géré par ce provider.
     */
    public function supportsClass(?string $class): bool
    {
        return $class === AuthenticatedUser::class;
    }
}
