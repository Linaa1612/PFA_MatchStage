<?php

declare(strict_types=1);

namespace App\Controller;

use App\DTO\CreateStudentProfileDTO;
use App\Entity\User;
use App\Service\Interfaces\StudentProfileServiceInterface;
use DomainException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/v1/profiles')]
final class StudentProfileController extends AbstractController
{
    public function __construct(
        private readonly StudentProfileServiceInterface $studentProfileService
    ) {
    }

    #[Route('/student', name: 'create_student_profile', methods: ['POST'])]
    public function createStudentProfile(Request $request): JsonResponse
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json([
                'success' => false,
                'message' => 'User not authenticated.'
            ], Response::HTTP_UNAUTHORIZED);
        }

        $data = $request->toArray();

        $dto = new CreateStudentProfileDTO(
            $data['description'] ?? null,
            $data['photo'] ?? null
        );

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
}