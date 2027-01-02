<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\LoginRequestDTO;
use App\Repository\Interfaces\UserRepositoryInterface;
use App\Service\Interfaces\LoginServiceInterface;
use App\Service\Interfaces\TokenServiceInterface;
use DomainException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class LoginService implements LoginServiceInterface
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly TokenServiceInterface $tokenService,
    ) {
    }

    public function login(LoginRequestDTO $dto): string
    {
        // 1. Rechercher l'utilisateur selon le moyen de connexion.
        if ($dto->email !== null && trim($dto->email) !== '') {
            $user = $this->userRepository->getByEmail(
                mb_strtolower(trim($dto->email))
            );
        } else {
            $user = $this->userRepository->getByPhone(
                trim($dto->phone ?? '')
            );
        }

        // 2. Vérifier que le compte existe.
        if ($user === null) {
            throw new DomainException(
                'Identifiants incorrects.'
            );
        }

        // 3. Vérifier le mot de passe.
        $passwordHash = $user->getPasswordHash();

        if (
            $passwordHash === null
            || !$this->passwordHasher->isPasswordValid(
                $user,
                $dto->password ?? ''
            )
        ) {
            throw new DomainException(
                'Identifiants incorrects.'
            );
        }

        // 4. Vérifier que le compte est actif.
        if (!$user->isActive()) {
            throw new DomainException(
                'Votre compte n’est pas actif.'
            );
        }

        // 5. Vérifier que le compte n'est pas bloqué.
        if ($user->isBlocked()) {
            throw new DomainException(
                'Votre compte est bloqué.'
            );
        }

        // 6. Vérifier le contact utilisé pour la connexion.
        if ($dto->email !== null && trim($dto->email) !== '') {
            if (!$user->isEmailVerified()) {
                throw new DomainException(
                    'Votre adresse email n’est pas vérifiée.'
                );
            }
        } else {
            if (!$user->isPhoneVerified()) {
                throw new DomainException(
                    'Votre numéro de téléphone n’est pas vérifié.'
                );
            }
        }

        // 7. Générer le JWT après toutes les vérifications.
        return $this->tokenService->generateAccessToken($user);
    }
}
