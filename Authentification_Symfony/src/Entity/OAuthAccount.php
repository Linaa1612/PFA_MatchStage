<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\AuthProvider;
use App\Repository\Doctrine\DoctrineOAuthAccountRepository;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: DoctrineOAuthAccountRepository::class)]
#[ORM\Table(name: 'oauth_accounts')]
#[ORM\UniqueConstraint(name: 'uniq_oauth_provider_account', columns: ['provider', 'provider_user_id'])]
class OAuthAccount
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(enumType: AuthProvider::class, length: 20)]
    private AuthProvider $provider;

    #[ORM\Column(length: 255, name: 'provider_user_id')]
    private string $providerUserId;

    #[ORM\Column]
    private DateTimeImmutable $createdAt;

    public function __construct(User $user, AuthProvider $provider, string $providerUserId)
    {
        $this->id = Uuid::v7();
        $this->user = $user;
        $this->provider = $provider;
        $this->providerUserId = $providerUserId;
        $this->createdAt = new DateTimeImmutable();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getProvider(): AuthProvider
    {
        return $this->provider;
    }

    public function getProviderUserId(): string
    {
        return $this->providerUserId;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
