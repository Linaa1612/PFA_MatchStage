<?php

declare(strict_types=1);

namespace App\Controller;

use App\DTO\CreateCompanyProfileDTO;
use App\DTO\UpdateCompanyProfileDTO;
use App\Entity\User;
use App\Repository\Interfaces\UserRepositoryInterface;
use App\Security\AuthenticatedUser;
use App\Service\Interfaces\CompanyProfileServiceInterface;
use DomainException;
use RuntimeException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

#[Route('/api/v1/profiles')]
final class CompanyProfileController extends AbstractController
{
    public function __construct(
        private readonly CompanyProfileServiceInterface $companyProfileService,
        private readonly UserRepositoryInterface $userRepository
    ) {
    }

    /**
     * Get the authenticated Company User Entity from JWT.
     */
    private function getAuthenticatedCompanyUser(): ?User
    {
        $authenticatedUser = $this->getUser();

        if (!$authenticatedUser instanceof AuthenticatedUser) {
            return null;
        }

        if (!in_array('ROLE_ENTREPRISE', $authenticatedUser->getRoles(), true)) {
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
            $user === null ||
            !$user->isActive() ||
            $user->isBlocked()
        ) {
            return null;
        }

        return $user;
    }

    // CREATE COMPANY PROFILE
    #[Route('/company', name: 'create_company_profile', methods: ['POST'])]
    public function createCompanyProfile(Request $request): JsonResponse
    {
        $user = $this->getAuthenticatedCompanyUser();

        if ($user === null) {
            return $this->json([
                'success' => false,
                'message' => 'User not authenticated or not authorized.'
            ], Response::HTTP_UNAUTHORIZED);
        }

        $companyName = $request->request->get('companyName');
        $logo = $request->files->get('logo');

        if (!is_string($companyName) || trim($companyName) === '') {
            return $this->json([
                'success' => false,
                'message' => 'Company name is required.'
            ], Response::HTTP_BAD_REQUEST);
        }

        if ($logo !== null && !$logo instanceof UploadedFile) {
            return $this->json([
                'success' => false,
                'message' => 'Invalid logo file.'
            ], Response::HTTP_BAD_REQUEST);
        }

        $dto = new CreateCompanyProfileDTO(
            trim($companyName),
            $logo,
            $request->request->get('description'),
            $request->request->get('sector'),
            $request->request->get('address'),
            $request->request->get('city'),
            $request->request->get('website'),
            $request->request->get('contactPhone'),
            $request->request->get('contactEmail')
        );

        try {
            $profile = $this->companyProfileService->createProfile(
                $user,
                $dto
            );

            return $this->json([
                'success' => true,
                'message' => 'Company profile created successfully.',
                'data' => [
                    'id' => $profile->getId()->toRfc4122(),
                    'companyName' => $profile->getCompanyName(),
                    'logo' => $profile->getLogo(),
                    'description' => $profile->getDescription(),
                    'sector' => $profile->getSector(),
                    'address' => $profile->getAddress(),
                    'city' => $profile->getCity(),
                    'website' => $profile->getWebsite(),
                    'contactPhone' => $profile->getContactPhone(),
                    'contactEmail' => $profile->getContactEmail()
                ]
            ], Response::HTTP_CREATED);

        } catch (DomainException $e) {
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], Response::HTTP_CONFLICT);

        } catch (RuntimeException $e) {
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    // GET MY COMPANY PROFILE
    #[Route('/company/me', name: 'get_my_company_profile', methods: ['GET'])]
    public function getMyCompanyProfile(): JsonResponse
    {
        $user = $this->getAuthenticatedCompanyUser();

        if ($user === null) {
            return $this->json([
                'success' => false,
                'message' => 'User not authenticated or not authorized.'
            ], Response::HTTP_UNAUTHORIZED);
        }

        $profile = $this->companyProfileService->getProfile($user);

        if ($profile === null) {
            return $this->json([
                'success' => false,
                'message' => 'Company profile not found.'
            ], Response::HTTP_NOT_FOUND);
        }

        return $this->json([
            'success' => true,
            'message' => 'Company profile retrieved successfully.',
            'data' => [
                'id' => $profile->getId()->toRfc4122(),
                'companyName' => $profile->getCompanyName(),
                'logo' => $profile->getLogo(),
                'description' => $profile->getDescription(),
                'sector' => $profile->getSector(),
                'address' => $profile->getAddress(),
                'city' => $profile->getCity(),
                'website' => $profile->getWebsite(),
                'contactPhone' => $profile->getContactPhone(),
                'contactEmail' => $profile->getContactEmail(),
                'createdAt' => $profile->getCreatedAt()?->format('Y-m-d H:i:s'),
                'updatedAt' => $profile->getUpdatedAt()?->format('Y-m-d H:i:s')
            ]
        ], Response::HTTP_OK);
    }

    // UPDATE COMPANY PROFILE
    #[Route('/company', name: 'update_company_profile', methods: ['PUT'])]
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $this->getAuthenticatedCompanyUser();

        if ($user === null) {
            return $this->json([
                'success' => false,
                'message' => 'User not authenticated or not authorized.'
            ], Response::HTTP_UNAUTHORIZED);
        }

        try {
            $data = $request->toArray();
        } catch (\JsonException) {
            return $this->json([
                'success' => false,
                'message' => 'Invalid JSON body.'
            ], Response::HTTP_BAD_REQUEST);
        }

        $dto = new UpdateCompanyProfileDTO(
            $data['companyName'] ?? null,
            $data['description'] ?? null,
            $data['sector'] ?? null,
            $data['address'] ?? null,
            $data['city'] ?? null,
            $data['website'] ?? null,
            $data['contactPhone'] ?? null,
            $data['contactEmail'] ?? null
        );

        try {
            $profile = $this->companyProfileService->updateProfile(
                $user,
                $dto
            );

            return $this->json([
                'success' => true,
                'message' => 'Company profile updated successfully.',
                'data' => [
                    'companyName' => $profile->getCompanyName(),
                    'description' => $profile->getDescription(),
                    'sector' => $profile->getSector(),
                    'address' => $profile->getAddress(),
                    'city' => $profile->getCity(),
                    'website' => $profile->getWebsite(),
                    'contactPhone' => $profile->getContactPhone(),
                    'contactEmail' => $profile->getContactEmail(),
                ]
            ]);

        } catch (DomainException $e) {
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], Response::HTTP_NOT_FOUND);
        }
    }

    // UPDATE COMPANY LOGO
    #[Route('/company/logo', name: 'update_company_logo', methods: ['POST'])]
    public function updateLogo(Request $request): JsonResponse
    {
        $user = $this->getAuthenticatedCompanyUser();

        if ($user === null) {
            return $this->json([
                'success' => false,
                'message' => 'User not authenticated or not authorized.'
            ], Response::HTTP_UNAUTHORIZED);
        }

        $logo = $request->files->get('logo');

        if (!$logo instanceof UploadedFile) {
            return $this->json([
                'success' => false,
                'message' => 'Logo file is required.'
            ], Response::HTTP_BAD_REQUEST);
        }

        try {
            $profile = $this->companyProfileService->updateLogo(
                $user,
                $logo
            );

            return $this->json([
                'success' => true,
                'message' => 'Company logo updated successfully.',
                'logo' => $profile->getLogo(),
            ]);

        } catch (DomainException $e) {
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], Response::HTTP_NOT_FOUND);

        } catch (RuntimeException $e) {
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }
}
