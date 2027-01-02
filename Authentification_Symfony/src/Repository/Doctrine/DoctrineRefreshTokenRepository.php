<?php

declare(strict_types=1);

namespace App\Repository\Doctrine;

use App\Entity\RefreshToken;
use App\Repository\Interfaces\RefreshTokenRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\User;
use Doctrine\DBAL\LockMode;

final class DoctrineRefreshTokenRepository extends ServiceEntityRepository implements RefreshTokenRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RefreshToken::class);
    }

    public function getByTokenHash(string $tokenHash): ?RefreshToken
    {
        return $this->findOneBy(['tokenHash' => $tokenHash]);
    }

    public function save(RefreshToken $token): void
    {
        $this->getEntityManager()->persist($token);
        $this->getEntityManager()->flush();
    }

    public function remove(RefreshToken $token): void
    {
        $this->getEntityManager()->remove($token);
        $this->getEntityManager()->flush();
    }
    public function getAllByUser(User $user): array
    {
        return $this->findBy(
            ['user' => $user],
            ['createdAt' => 'DESC']
             );
    }
    public function getByTokenHashForUpdate(string $tokenHash): ?RefreshToken
{
    return $this->createQueryBuilder('rt')
        ->where('rt.tokenHash = :tokenHash')
        ->setParameter('tokenHash', $tokenHash)
        ->getQuery()
        ->setLockMode(LockMode::PESSIMISTIC_WRITE)
        ->getOneOrNullResult();
}
}
