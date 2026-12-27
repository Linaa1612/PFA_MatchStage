<?php

declare(strict_types=1);

namespace App\Repository\Interfaces;

use App\Entity\StudentProfile;
use Symfony\Component\Uid\Uuid;

interface StudentProfileRepositoryInterface
{
    public function save(StudentProfile $profile): void;

    public function getById(Uuid $id): ?StudentProfile;

    public function getByUserId(Uuid $userId): ?StudentProfile;

    public function delete(StudentProfile $profile): void;
}
