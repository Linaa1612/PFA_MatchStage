<?php

declare(strict_types=1);

namespace App\Repository\Doctrine;

use App\Entity\CompanyProfile;
use App\Repository\Interfaces\CompanyProfileRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

final class DoctrineCompanyProfileRepository extends ServiceEntityRepository implements CompanyProfileRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CompanyProfile::class);
    }

    public function save(CompanyProfile $profile): void
    {
        $this->getEntityManager()->persist($profile);
        $this->getEntityManager()->flush();
    }

    public function getById(Uuid $id): ?CompanyProfile
    {
        return $this->find($id);
    }

    public function getByUserId(Uuid $userId): ?CompanyProfile
    {
        return $this->findOneBy(['user' => $userId]);
    }

    public function delete(CompanyProfile $profile): void
    {
        $profile->getUser()->setCompanyProfile(null);
        $this->getEntityManager()->remove($profile);
        $this->getEntityManager()->flush();
    }
}
