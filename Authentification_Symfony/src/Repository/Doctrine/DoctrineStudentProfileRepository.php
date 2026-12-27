<?php

declare(strict_types=1);

namespace App\Repository\Doctrine;

use App\Entity\StudentProfile;
use App\Repository\Interfaces\StudentProfileRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

final class DoctrineStudentProfileRepository extends ServiceEntityRepository implements StudentProfileRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StudentProfile::class);
    }

    public function save(StudentProfile $profile): void
    {
        $this->getEntityManager()->persist($profile);
        $this->getEntityManager()->flush();
    }

    public function getById(Uuid $id): ?StudentProfile
    {
        return $this->find($id);
    }

    public function getByUserId(Uuid $userId): ?StudentProfile
    {
        return $this->findOneBy(['user' => $userId]);
    }

    public function delete(StudentProfile $profile): void
    {
        $profile->getUser()->setStudentProfile(null);
        $this->getEntityManager()->remove($profile);
        $this->getEntityManager()->flush();
    }
}
