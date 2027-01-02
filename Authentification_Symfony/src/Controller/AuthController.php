<?php

declare(strict_types=1);

namespace App\Controller;

use App\DTO\RegisterRequestDTO;
use App\Service\RegistrationService;
use DomainException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use App\DTO\LoginRequestDTO;
use App\Service\LoginService;

use App\DTO\SetPasswordRequestDTO;
use App\Service\SetPasswordService;

final class AuthController extends AbstractController
{
    public function __construct(
        private readonly RegistrationService $registrationService,
        private readonly SerializerInterface $serializer,
        private readonly ValidatorInterface $validator,
        private readonly SetPasswordService $setPasswordService,
        private readonly LoginService $loginService,

    ) {}

    #[Route('/api/v1/register', name: 'api_register', methods: ['POST'])]
    public function register(Request $request): JsonResponse
    {
        try {
            // Désérialiser le JSON vers le DTO.
            /** @var RegisterRequestDTO $dto */
            $dto = $this->serializer->deserialize(
                $request->getContent(),
                RegisterRequestDTO::class,
                'json'
            );

            // Validation Symfony du DTO.
            $errors = $this->validator->validate($dto);

            if (count($errors) > 0) {
                $violations = [];

                foreach ($errors as $error) {
                    $violations[] = [
                        'field' => $error->getPropertyPath(),
                        'message' => $error->getMessage(),
                    ];
                }

                return $this->json([
                    'success' => false,
                    'message' => 'Les données envoyées sont invalides.',
                    'errors' => $violations,
                ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
            }

            // Créer le compte et son profil.
            $user = $this->registrationService->register($dto);

            return $this->json([
                'success' => true,
                'message' => 'Inscription créée. Veuillez vérifier votre contact.',
                'data' => [
                    'userId' => $user->getId()->toRfc4122(),
                    'role' => $user->getRole()->name,
                    'verificationRequired' => true,
                    'channel' => $user->getEmail() !== null
                        ? 'EMAIL'
                        : 'WHATSAPP',
                ],
            ], JsonResponse::HTTP_CREATED);

        } catch (\JsonException) {
            return $this->json([
                'success' => false,
                'message' => 'Le JSON envoyé est invalide.',
            ], JsonResponse::HTTP_BAD_REQUEST);

        } catch (DomainException $exception) {
            return $this->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], JsonResponse::HTTP_CONFLICT);

        } catch (\Throwable $exception) {
            return $this->json([
                'success' => false,
                'message' => 'Une erreur interne est survenue.',
            ], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }
        
    }


    #[Route('/api/v1/set-password/{userId}', name: 'api_set_password', methods: ['POST'])]
    public function setPassword(
        string $userId,
        Request $request
    ): JsonResponse {
        try {
            /** @var SetPasswordRequestDTO $dto */
            $dto = $this->serializer->deserialize(
                $request->getContent(),
                SetPasswordRequestDTO::class,
                'json'
            );

            $errors = $this->validator->validate($dto);

            if (count($errors) > 0) {
                $violations = [];

                foreach ($errors as $error) {
                    $violations[] = [
                        'field' => $error->getPropertyPath(),
                        'message' => $error->getMessage(),
                    ];
                }

                return $this->json([
                    'success' => false,
                    'message' => 'Les données envoyées sont invalides.',
                    'errors' => $violations,
                ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
            }

            $this->setPasswordService->setPassword($userId, $dto);

            return $this->json([
                'success' => true,
                'message' => 'Mot de passe défini. Votre compte est maintenant actif.',
            ]);

        } catch (DomainException $exception) {
            return $this->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], JsonResponse::HTTP_BAD_REQUEST);

        } catch (\Throwable $exception) {
            error_log($exception->__toString());

            return $this->json([
                'success' => false,
                'message' => 'Une erreur interne est survenue.',
            ], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }
    }


    #[Route('/api/v1/login', name: 'api_login', methods: ['POST'])]
    public function login(Request $request): JsonResponse
    {
        try {
            /** @var LoginRequestDTO $dto */
            $dto = $this->serializer->deserialize(
                $request->getContent(),
                LoginRequestDTO::class,
                'json'
            );

            // Validation des données reçues.
            $errors = $this->validator->validate($dto);

            if (count($errors) > 0) {
                $violations = [];

                foreach ($errors as $error) {
                    $violations[] = [
                        'field' => $error->getPropertyPath(),
                        'message' => $error->getMessage(),
                    ];
                }

                return $this->json([
                    'success' => false,
                    'message' => 'Les données envoyées sont invalides.',
                    'errors' => $violations,
                ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
            }

            // Authentifier l'utilisateur et récupérer son JWT.
            $accessToken = $this->loginService->login($dto);

            return $this->json([
                'success' => true,
                'message' => 'Connexion réussie.',
                'data' => [
                    'accessToken' => $accessToken,
                    'tokenType' => 'Bearer',
                ],
            ], JsonResponse::HTTP_OK);

        } catch (DomainException $exception) {
            return $this->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], JsonResponse::HTTP_UNAUTHORIZED);

        } catch (\JsonException) {
            return $this->json([
                'success' => false,
                'message' => 'Le JSON envoyé est invalide.',
            ], JsonResponse::HTTP_BAD_REQUEST);

        } catch (\Throwable $exception) {
            error_log($exception->__toString());

            return $this->json([
                'success' => false,
                'message' => 'Une erreur interne est survenue.',
            ], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }
    }


}
