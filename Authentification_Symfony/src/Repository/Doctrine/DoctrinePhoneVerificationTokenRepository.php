<?php

declare(strict_types=1);

namespace App\Repository\Doctrine;

use App\Entity\PhoneVerificationToken;
use App\Repository\Interfaces\PhoneVerificationTokenRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class DoctrinePhoneVerificationTokenRepository extends ServiceEntityRepository implements PhoneVerificationTokenRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PhoneVerificationToken::class);
    }

    public function getByTokenHash(string $tokenHash): ?PhoneVerificationToken
    {
        return $this->findOneBy(['tokenHash' => $tokenHash]);
    }

    public function save(PhoneVerificationToken $token): void
    {
        $this->getEntityManager()->persist($token);
        $this->getEntityManager()->flush();
    }

    public function remove(PhoneVerificationToken $token): void
    {
        $this->getEntityManager()->remove($token);
        $this->getEntityManager()->flush();
    }
}
