<?php

declare(strict_types=1);

namespace App\Repository\Interfaces;

use App\Entity\User;
use Symfony\Component\Uid\Uuid;

interface UserRepositoryInterface
{
    public function getById(Uuid $id): ?User;

    public function getByEmail(string $email): ?User;

    public function getByPhone(string $phone): ?User;

    public function save(User $user): void;

    public function remove(User $user): void;
    
    /** @return User[] */
    public function getPage(int $page, int $limit): array;

    public function countAll(): int;
}
