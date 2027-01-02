<?php

namespace App\Security;

use Symfony\Component\Security\Core\User\UserInterface;

final class AuthenticatedUser implements UserInterface
{
    public function __construct(
        private readonly string $identifier,
        private readonly array $roles
    ) {
    }

    /**
     * Retourne l'identifiant unique de l'utilisateur.
     *
     * Hada howa l'identifiant li Symfony kayst3mel
     * bach y3ref chkon howa l'utilisateur.
     */
    public function getUserIdentifier(): string
    {
        return $this->identifier;
    }

    /**
     * Retourne les roles de l'utilisateur.
     *
     * Kan3tiw Symfony les permissions dyalo.
     */
    public function getRoles(): array
    {
        return array_values(array_unique($this->roles));
    }

    /**
     * Aucun mot de passe temporaire à supprimer ici.
     *
     * Ma 3andnach credentials temporaires f had class.
     */
    public function eraseCredentials(): void
    {
    }
}
