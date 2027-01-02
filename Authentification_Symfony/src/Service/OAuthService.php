<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\OAuthAccount;
use App\Entity\User;
use App\Enum\AuthProvider;
use App\Repository\Interfaces\OAuthAccountRepositoryInterface;
use App\Repository\Interfaces\UserRepositoryInterface;
use RuntimeException;

final class OAuthService
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly OAuthAccountRepositoryInterface $oauthAccounts
    ) {
    }

    /**
     * Recherche ou crée un utilisateur à partir de son compte OAuth.
     */
    public function findOrCreateUser(
        AuthProvider $provider,
        string $providerUserId,
        ?string $email,
        string $firstName,
        string $lastName,
        bool $emailVerified
    ): User {
        // Vérifier si le compte OAuth existe déjà.
        $oauthAccount = $this->oauthAccounts->getByProviderAccount(
            $provider,
            $providerUserId
        );

        if ($oauthAccount !== null) {
            return $oauthAccount->getUser();
        }

        // Un email vérifié est nécessaire pour créer ou associer un compte.
        if (!$emailVerified || $email === null || trim($email) === '') {
            throw new RuntimeException(
                'A verified email address is required for OAuth authentication.'
            );
        }

        // Rechercher un utilisateur MatchStage existant.
        $user = $this->users->getByEmail($email);

        if ($user === null) {
            // Créer un nouvel utilisateur.
            $user = new User(
                $firstName,
                $lastName,
                $email
            );

            $user->markEmailVerified();

            $this->users->save($user);
        }

        // Associer le compte externe à l'utilisateur.
        $oauthAccount = new OAuthAccount(
            $user,
            $provider,
            $providerUserId
        );

        $this->oauthAccounts->save($oauthAccount);

        return $user;
    }

    /**
     * Associer un compte externe à un utilisateur connecté.
     */
    public function linkAccount(
        User $user,
        AuthProvider $provider,
        string $providerUserId
    ): void {
        $existingAccount = $this->oauthAccounts->getByProviderAccount(
            $provider,
            $providerUserId
        );

        if ($existingAccount !== null) {
            if ($existingAccount->getUser()->getId()->equals($user->getId())) {
                return;
            }

            throw new RuntimeException(
                'This external account is already associated with another user.'
            );
        }

        $accountForProvider = $this->oauthAccounts->getByUserAndProvider(
            $user,
            $provider
        );

        if ($accountForProvider !== null) {
            throw new RuntimeException(
                'An account for this provider is already linked.'
            );
        }

        $account = new OAuthAccount(
            $user,
            $provider,
            $providerUserId
        );

        $this->oauthAccounts->save($account);
    }

    /**
     * Récupérer les comptes externes associés à un utilisateur.
     */
    public function getLinkedAccounts(User $user): array
    {
        return $this->oauthAccounts->getAllByUser($user);
    }

    /**
     * Dissocier un compte externe.
     */
    public function unlinkAccount(
        User $user,
        AuthProvider $provider
    ): bool {
        $account = $this->oauthAccounts->getByUserAndProvider(
            $user,
            $provider
        );

        if ($account === null) {
            return false;
        }

        $this->oauthAccounts->remove($account);

        return true;
    }
}
