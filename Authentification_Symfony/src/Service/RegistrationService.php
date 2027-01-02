<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\RegisterRequestDTO;
use App\Entity\User;
use App\Entity\StudentProfile;
use App\Entity\CompanyProfile;
use App\Enum\UserRole;
use App\Repository\Interfaces\UserRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use DomainException;

final class RegistrationService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepositoryInterface $userRepository,
    ) {
    }

    /**
     * Crée un compte utilisateur et son profil associé.
     *
     * La création de User et Profile est atomique :
     * si une opération échoue, toute la transaction est annulée.
     */
    public function register(RegisterRequestDTO $dto): User
    {
        // 1. Valider les données reçues.
        // $dto->validateRegistration();

        // 2. Vérifier le rôle demandé.
        $role = match ($dto->role) {
            'STAGAIRE' => UserRole::STAGAIRE,
            'ENTREPRISE' => UserRole::ENTREPRISE,
            default => throw new DomainException(
                'Le rôle demandé est invalide.'
            ),
        };

        // 3. Vérifier que l'email n'existe pas déjà.
        if (
            $dto->email !== null
            && $this->userRepository->getByEmail($dto->email) !== null
        ) {
            throw new DomainException(
                'Cette adresse email est déjà utilisée.'
            );
        }

        // 4. Vérifier que le téléphone n'existe pas déjà.
        if (
            $dto->phone !== null
            && $this->userRepository->getByPhone($dto->phone) !== null
        ) {
            throw new DomainException(
                'Ce numéro de téléphone est déjà utilisé.'
            );
        }

        // 5. Créer l'utilisateur et son profil dans une transaction.
        return $this->entityManager->wrapInTransaction(
            function (EntityManagerInterface $entityManager) use (
                $dto,
                $role
            ): User {

                // Création du compte utilisateur.
                $user = new User(
                    $dto->firstName,
                    $dto->lastName,
                    $dto->email,
                    $dto->phone
                );

                $user->setRole($role);

                // Le compte reste en attente de vérification.
                $user->setPasswordHash(null);
                $user->setActive(false);

                // Persister User sans effectuer de flush.
                $entityManager->persist($user);

                // Création du profil correspondant au rôle.
                if ($role === UserRole::STAGAIRE) {

                    $profile = new StudentProfile(
                        $user,
                        null,
                        null
                    );

                } else {

                    $profile = new CompanyProfile(
                        $user,
                        trim($dto->companyName)
                    );
                }

                // Persister le profil sans effectuer de flush.
                $entityManager->persist($profile);

                return $user;
            }
        );
    }
}
