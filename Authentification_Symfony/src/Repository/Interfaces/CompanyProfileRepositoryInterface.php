<?php

declare(strict_types=1);

namespace App\Repository\Interfaces;

use App\Entity\CompanyProfile;
use Symfony\Component\Uid\Uuid;

interface CompanyProfileRepositoryInterface
{
    public function save(CompanyProfile $profile): void;

    public function getById(Uuid $id): ?CompanyProfile;

    public function getByUserId(Uuid $userId): ?CompanyProfile;

    public function delete(CompanyProfile $profile): void;
}
