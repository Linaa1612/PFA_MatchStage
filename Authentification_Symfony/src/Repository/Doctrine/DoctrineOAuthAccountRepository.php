<?php

declare(strict_types=1);

namespace App\Repository\Doctrine;

use App\Entity\OAuthAccount;
use App\Enum\AuthProvider;
use App\Repository\Interfaces\OAuthAccountRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class DoctrineOAuthAccountRepository extends ServiceEntityRepository implements OAuthAccountRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OAuthAccount::class);
    }

    public function getByProviderAccount(AuthProvider $provider, string $providerUserId): ?OAuthAccount
    {
        return $this->findOneBy(['provider' => $provider, 'providerUserId' => $providerUserId]);
    }

    public function save(OAuthAccount $account): void
    {
        $this->getEntityManager()->persist($account);
        $this->getEntityManager()->flush();
    }

    public function remove(OAuthAccount $account): void
    {
        $this->getEntityManager()->remove($account);
        $this->getEntityManager()->flush();
    }
}
