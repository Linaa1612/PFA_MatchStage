<?php
declare(strict_types=1);
namespace App\Controller;

use App\DTO\CreateStudentProfileDTO;
use App\DTO\UpdateStudentDescriptionDTO;
use App\Entity\User;
use App\Repository\Interfaces\UserRepositoryInterface;
use App\Security\AuthenticatedUser;
use App\Service\Interfaces\StudentProfileServiceInterface;
use DomainException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

#[Route('/api/v1/profiles')]
final class StudentProfileController extends AbstractController
{
    public function __construct(
        private readonly StudentProfileServiceInterface $studentProfileService,
        private readonly UserRepositoryInterface $userRepository
    ) {
    }

    /**
     * Récupérer User Entity depuis AuthenticatedUser.
     */
    private function getAuthenticatedUserEntity(): ?User
    {
        $authenticatedUser = $this->getUser();

        if (!$authenticatedUser instanceof AuthenticatedUser) {
            return null;
        }

        try {
            $userId = Uuid::fromString(
                $authenticatedUser->getUserIdentifier()
            );
        } catch (\InvalidArgumentException) {
            return null;
        }

        $user = $this->userRepository->getById($userId);

        if (
            $user === null
            || !$user->isActive()
            || $user->isBlocked()
        ) {
            return null;
        }

        return $user;
    }

    #[Route('/student', name: 'create_student_profile', methods: ['POST'])]
    public function createStudentProfile(Request $request): JsonResponse
    {
        $user = $this->getAuthenticatedUserEntity();

        if ($user === null) {
            return $this->json([
                'success' => false,
                'message' => 'User not authenticated.'
            ], Response::HTTP_UNAUTHORIZED);
        }

        $description = $request->request->get('description');
        $photo = $request->files->get('photo');

        $dto = new CreateStudentProfileDTO(
            $description,
            $photo
        );

        if ($dto->description !== null && !is_string($dto->description)) {
            return $this->json([
                'success' => false,
                'message' => 'Description must be a string.'
            ], Response::HTTP_BAD_REQUEST);
        }

        if ($dto->photo !== null && !$dto->photo instanceof UploadedFile) {
            return $this->json([
                'success' => false,
                'message' => 'Invalid photo file.'
            ], Response::HTTP_BAD_REQUEST);
        }

        try {
            $profile = $this->studentProfileService->createProfile(
                $user,
                $dto->description,
                $dto->photo
            );

            return $this->json([
                'success' => true,
                'message' => 'Student profile created successfully.',
                'data' => [
                    'id' => $profile->getId()->toRfc4122(),
                    'description' => $profile->getDescription(),
                    'photo' => $profile->getPhoto()
                ]
            ], Response::HTTP_CREATED);

        } catch (DomainException $e) {
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], Response::HTTP_CONFLICT);
        }
    }

    #[Route('/me', name: 'get_my_student_profile', methods: ['GET'])]
    public function getMyProfile(): JsonResponse
    {
        $user = $this->getAuthenticatedUserEntity();

        if ($user === null) {
            return $this->json([
                'success' => false,
                'message' => 'User not authenticated.'
            ], Response::HTTP_UNAUTHORIZED);
        }

        $profile = $this->studentProfileService->getProfile($user);

        if ($profile === null) {
            return $this->json([
                'success' => false,
                'message' => 'Student profile not found.'
            ], Response::HTTP_NOT_FOUND);
        }

        return $this->json([
            'success' => true,
            'message' => 'Student profile retrieved successfully.',
            'data' => [
                'id' => $profile->getId()->toRfc4122(),
                'description' => $profile->getDescription(),
                'photo' => $profile->getPhoto(),
                'createdAt' => $profile->getCreatedAt()->format('Y-m-d H:i:s'),
                'updatedAt' => $profile->getUpdatedAt()->format('Y-m-d H:i:s')
            ]
        ], Response::HTTP_OK);
    }

    #[Route('/student', name: 'update_student_description', methods: ['PUT'])]
    public function updateStudentDescription(Request $request): JsonResponse
    {
        $user = $this->getAuthenticatedUserEntity();

        if ($user === null) {
            return $this->json([
                'success' => false,
                'message' => 'User not authenticated.'
            ], Response::HTTP_UNAUTHORIZED);
        }

        $data = $request->toArray();
        $description = $data['description'] ?? null;

        if (!is_string($description) || trim($description) === '') {
            return $this->json([
                'success' => false,
                'message' => 'Description is required.'
            ], Response::HTTP_BAD_REQUEST);
        }

        $dto = new UpdateStudentDescriptionDTO($description);

        try {
            $profile = $this->studentProfileService->updateDescription(
                $user,
                $dto->description
            );

            return $this->json([
                'success' => true,
                'message' => 'Student description updated successfully.',
                'data' => [
                    'description' => $profile->getDescription()
                ]
            ], Response::HTTP_OK);

        } catch (DomainException $e) {
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], Response::HTTP_NOT_FOUND);
        }
    }

    #[Route('/student/photo', name: 'update_student_photo', methods: ['POST'])]
    public function updateStudentPhoto(Request $request): JsonResponse
    {
        $user = $this->getAuthenticatedUserEntity();

        if ($user === null) {
            return $this->json([
                'success' => false,
                'message' => 'User not authenticated.'
            ], Response::HTTP_UNAUTHORIZED);
        }

        $photo = $request->files->get('photo');

        if (!$photo instanceof UploadedFile) {
            return $this->json([
                'success' => false,
                'message' => 'Photo is required.'
            ], Response::HTTP_BAD_REQUEST);
        }

        try {
            $profile = $this->studentProfileService->updatePhoto(
                $user,
                $photo
            );

            return $this->json([
                'success' => true,
                'message' => 'Student photo updated successfully.',
                'data' => [
                    'photo' => $profile->getPhoto()
                ]
            ], Response::HTTP_OK);

        } catch (DomainException $e) {
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], Response::HTTP_NOT_FOUND);

        } catch (\RuntimeException $e) {
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }
}
