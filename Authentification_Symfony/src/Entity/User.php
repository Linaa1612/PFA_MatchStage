<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\UserRole;
use App\Repository\Doctrine\DoctrineUserRepository;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

#[ORM\Entity(repositoryClass: DoctrineUserRepository::class)]
#[ORM\Table(name: 'users')]
#[ORM\HasLifecycleCallbacks]
class User implements PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\Column(length: 100)]
    private string $firstName;

    #[ORM\Column(length: 100)]
    private string $lastName;

    #[Assert\Email]
    #[ORM\Column(length: 180, unique: true, nullable: true)]
    private ?string $email = null;

    #[ORM\Column(length: 32, unique: true, nullable: true)]
    private ?string $phone = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $passwordHash = null;

    #[ORM\Column(enumType: UserRole::class, length: 1)]
    private UserRole $role = UserRole::STAGAIRE;

    #[ORM\Column]
    private bool $isActive = true;

    #[ORM\Column(options: ['default' => false])]
    private bool $isBlocked = false;

    #[ORM\Column]
    private bool $emailVerified = false;

    #[ORM\Column]
    private bool $phoneVerified = false;

    #[ORM\Column]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $updatedAt = null;

    #[ORM\OneToOne(mappedBy: 'user', targetEntity: StudentProfile::class)]
    private ?StudentProfile $studentProfile = null;

    #[ORM\OneToOne(mappedBy: 'user', targetEntity: CompanyProfile::class)]
    private ?CompanyProfile $companyProfile = null;

    public function __construct(string $firstName, string $lastName, ?string $email = null, ?string $phone = null)
    {
        $email = self::normalizeContact($email);
        $phone = self::normalizeContact($phone);
        self::assertHasContact($email, $phone);

        $this->id = Uuid::v7();
        $this->firstName = $firstName;
        $this->lastName = $lastName;
        $this->email = $email;
        if ($phone !== $this->phone) {
            $this->phoneVerified = false;
        }
        $this->phone = $phone;
        $this->createdAt = new DateTimeImmutable();
    }

    #[Assert\Callback]
    public function validateContact(ExecutionContextInterface $context): void
    {
        if ($this->email === null && $this->phone === null) {
            $context->buildViolation('An email address or phone number is required.')
                ->atPath('email')
                ->addViolation();
        }
    }

    #[ORM\PreUpdate]
    public function updateTimestamp(): void
    {
        $this->updatedAt = new DateTimeImmutable();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): self
    {
        $this->firstName = $firstName;

        return $this;
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): self
    {
        $this->lastName = $lastName;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): self
    {
        $email = self::normalizeContact($email);
        self::assertHasContact($email, $this->phone);
        $this->email = $email;

        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): self
    {
        $phone = self::normalizeContact($phone);
        self::assertHasContact($this->email, $phone);
        $this->phone = $phone;

        return $this;
    }

    public function getPasswordHash(): ?string
    {
        return $this->passwordHash;
    }
    
    public function getPassword(): ?string
    {
        return $this->passwordHash;
    }

    public function setPasswordHash(?string $passwordHash): self
    {
        $this->passwordHash = $passwordHash;

        return $this;
    }

    public function getRole(): UserRole
    {
        return $this->role;
    }

    public function setRole(UserRole $role): self
    {
        $this->role = $role;

        return $this;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setActive(bool $isActive): self
    {
        $this->isActive = $isActive;

        return $this;
    }

    public function isBlocked(): bool
    {
        return $this->isBlocked;
    }

    public function setBlocked(bool $isBlocked): self
    {
        $this->isBlocked = $isBlocked;

        return $this;
    }

    public function isEmailVerified(): bool
    {
        return $this->emailVerified;
    }

    public function markEmailVerified(): self
    {
        $this->emailVerified = true;

        return $this;
    }

    public function isPhoneVerified(): bool
    {
        return $this->phoneVerified;
    }

    public function markPhoneVerified(): self
    {
        $this->phoneVerified = true;

        return $this;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function getStudentProfile(): ?StudentProfile
    {
        return $this->studentProfile;
    }

    public function setStudentProfile(?StudentProfile $studentProfile): self
    {
        $this->studentProfile = $studentProfile;

        if ($studentProfile !== null && $studentProfile->getUser() !== $this) {
            $studentProfile->setUser($this);
        }

        return $this;
    }

    public function getCompanyProfile(): ?CompanyProfile
    {
        return $this->companyProfile;
    }

    public function setCompanyProfile(?CompanyProfile $companyProfile): self
    {
        $this->companyProfile = $companyProfile;

        if ($companyProfile !== null && $companyProfile->getUser() !== $this) {
            $companyProfile->setUser($this);
        }

        return $this;
    }

    private static function normalizeContact(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        return $value === '' ? null : $value;
    }

    private static function assertHasContact(?string $email, ?string $phone): void
    {
        if ($email === null && $phone === null) {
            throw new InvalidArgumentException('A user must have an email address or phone number.');
        }
    }
}
