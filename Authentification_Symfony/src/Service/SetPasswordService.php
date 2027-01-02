<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\SetPasswordRequestDTO;
use App\Entity\User;
use App\Repository\Interfaces\UserRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\Uid\Uuid;
use DomainException;
use App\Service\Interfaces\SetPasswordServiceInterface;

final class SetPasswordService implements SetPasswordServiceInterface
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly PasswordHasherFactoryInterface $hasherFactory,
    ) {}

    public function setPassword(
        string $userId,
        SetPasswordRequestDTO $dto
    ): void {
        // 1. Vérifier le format UUID.
        try {
            $uuid = Uuid::fromString($userId);
        } catch (\InvalidArgumentException) {
            throw new DomainException('Identifiant utilisateur invalide.');
        }

        // 2. Récupérer l'utilisateur.
        $user = $this->userRepository->getById($uuid);

        if (!$user instanceof User) {
            throw new DomainException('Utilisateur introuvable.');
        }

        // 3. Vérifier que le compte n'est pas bloqué.
        if ($user->isBlocked()) {
            throw new DomainException('Ce compte est bloqué.');
        }

        // 4. Vérifier que le compte n'est pas déjà actif.
        if ($user->isActive()) {
            throw new DomainException('Ce compte est déjà activé.');
        }

        // 5. Vérifier le canal de contact.
        $contactVerified = $user->getEmail() !== null
            ? $user->isEmailVerified()
            : $user->isPhoneVerified();

        if (!$contactVerified) {
            throw new DomainException(
                'Vous devez vérifier votre adresse email ou votre téléphone.'
            );
        }

        // 6. Vérifier qu'aucun mot de passe n'est déjà défini.
        if ($user->getPasswordHash() !== null) {
            throw new DomainException(
                'Un mot de passe a déjà été défini pour ce compte.'
            );
        }

        // 7. Vérifier la confirmation.
        if ($dto->password !== $dto->passwordConfirmation) {
            throw new DomainException(
                'Les deux mots de passe ne correspondent pas.'
            );
        }

        // 8. Hasher le mot de passe.
        $hasher = $this->hasherFactory->getPasswordHasher(User::class);

        $hashedPassword = $hasher->hash($dto->password);

        // 9. Enregistrer le mot de passe et activer le compte.
        $user->setPasswordHash($hashedPassword);
        $user->setActive(true);

        $this->entityManager->flush();
    }
}
