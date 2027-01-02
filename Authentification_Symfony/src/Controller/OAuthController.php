<?php

declare(strict_types=1);

namespace App\Controller;

use App\Enum\AuthProvider;
use App\Service\OAuthService;
use App\Service\Interfaces\TokenServiceInterface;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Throwable;
use App\Service\Interfaces\RefreshTokenServiceInterface;

final class OAuthController extends AbstractController
    { public function __construct(
        private readonly OAuthService $oauthService,
        private readonly TokenServiceInterface $tokenService,
        private readonly RefreshTokenServiceInterface $refreshTokenService,
        private readonly HttpClientInterface $httpClient
    ) {
    }

    #[Route('/api/v1/oauth/google', name: 'oauth_google', methods: ['GET'])]
    public function google(ClientRegistry $clientRegistry): RedirectResponse
    {
        return $clientRegistry
            ->getClient('google')
            ->redirect(['email', 'profile']);
    }

    #[Route('/api/v1/oauth/google/callback', name: 'oauth_google_callback', methods: ['GET'])]
    public function googleCallback(ClientRegistry $clientRegistry): JsonResponse
    {
        try {
            $client = $clientRegistry->getClient('google');

            $accessToken = $client->getAccessToken();
            $googleUser = $client->fetchUserFromToken($accessToken);

            $data = $googleUser->toArray();

            $email = $data['email'] ?? null;
            $emailVerified = $data['email_verified'] ?? false;

            $user = $this->oauthService->findOrCreateUser(
                AuthProvider::GOOGLE,
                (string) $googleUser->getId(),
                $email,
                $data['given_name'] ?? 'Google user',
                $data['family_name'] ?? '',
                $emailVerified === true
            );

            return $this->createTokenResponse($user, 'Google');

        } catch (IdentityProviderException | \RuntimeException $exception) {
            return $this->json([
                'message' => 'Échec de l’authentification Google.',
            ], 401);
        }
    }

    #[Route('/api/v1/oauth/github', name: 'oauth_github', methods: ['GET'])]
    public function github(ClientRegistry $clientRegistry): RedirectResponse
    {
        return $clientRegistry
            ->getClient('github')
            ->redirect(['user:email']);
    }

    #[Route('/api/v1/oauth/github/callback', name: 'oauth_github_callback', methods: ['GET'])]
    public function githubCallback(ClientRegistry $clientRegistry): JsonResponse
    {
        try {
            $client = $clientRegistry->getClient('github');

            $accessToken = $client->getAccessToken();
            $githubUser = $client->fetchUserFromToken($accessToken);

            $data = $githubUser->toArray();

            // Récupérer l'adresse email principale et vérifiée.
            $response = $this->httpClient->request(
                'GET',
                'https://api.github.com/user/emails',
                [
                    'auth_bearer' => $accessToken->getToken(),
                    'headers' => [
                        'Accept' => 'application/vnd.github+json',
                        'X-GitHub-Api-Version' => '2022-11-28',
                        'User-Agent' => 'MatchStage',
                    ],
                ]
            );

            $emails = $response->toArray();

            $email = null;

            foreach ($emails as $githubEmail) {
                if (
                    ($githubEmail['primary'] ?? false) === true
                    && ($githubEmail['verified'] ?? false) === true
                ) {
                    $email = $githubEmail['email'];
                    break;
                }
            }

            $fullName = trim($data['name'] ?? $data['login'] ?? 'GitHub user');

            $nameParts = preg_split('/\s+/', $fullName, 2);

            $firstName = $nameParts[0] ?? 'GitHub user';
            $lastName = $nameParts[1] ?? '';

            $user = $this->oauthService->findOrCreateUser(
                AuthProvider::GITHUB,
                (string) $githubUser->getId(),
                $email,
                $firstName,
                $lastName,
                $email !== null
            );

            return $this->createTokenResponse($user, 'GitHub');

        } catch (IdentityProviderException | \RuntimeException $exception) {
            return $this->json([
                'message' => 'Échec de l’authentification GitHub.',
            ], 401);
        }
    }

    private function createTokenResponse(
        \App\Entity\User $user,
        string $provider
    ): JsonResponse {
        $accessToken = $this->tokenService->generateAccessToken($user);
        $refreshToken = $this->refreshTokenService->generateRefreshToken($user);

        return $this->json([
            'message' => "Authentification {$provider} réussie.",
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'token_type' => 'Bearer',
        ]);
    }
}
