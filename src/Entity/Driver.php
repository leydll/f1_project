<?php

namespace App\Entity;

use App\Repository\DriverRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DriverRepository::class)]
class Driver
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private ?string $firstName = null;

    #[ORM\Column(length: 100)]
    private ?string $lastName = null;

    public const ROLE_TITULAIRE = 'titulaire';
    public const ROLE_RESERVISTE = 'reserviste';

    #[ORM\Column(length: 20)]
    private string $role = self::ROLE_TITULAIRE;

    #[ORM\Column(options: ['default' => 12])]
    private int $licensePoints = 12;

    #[ORM\Column(type: 'date_immutable')]
    private ?\DateTimeImmutable $startedAt = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $isSuspended = false;

    #[ORM\ManyToOne(inversedBy: 'drivers')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Team $team = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): self
    {
        $this->firstName = $firstName;

        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): self
    {
        $this->lastName = $lastName;

        return $this;
    }

    public static function getAvailableRoles(): array
    {
        return [self::ROLE_TITULAIRE, self::ROLE_RESERVISTE];
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function setRole(string $role): self
    {
        $normalized = strtolower(trim($role));

        if (!\in_array($normalized, self::getAvailableRoles(), true)) {
            throw new \InvalidArgumentException(sprintf('Rôle de pilote "%s" invalide.', $role));
        }

        $this->role = $normalized;

        return $this;
    }

    public function getLicensePoints(): int
    {
        return $this->licensePoints;
    }

    public function setLicensePoints(int $licensePoints): self
    {
        $this->licensePoints = max(0, $licensePoints);

        return $this;
    }

    public function decreaseLicensePoints(int $points): void
    {
        $this->licensePoints = max(0, $this->licensePoints - max(0, $points));
    }

    public function getStartedAt(): ?\DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function setStartedAt(\DateTimeImmutable $startedAt): self
    {
        $this->startedAt = $startedAt;

        return $this;
    }

    public function isSuspended(): bool
    {
        return $this->isSuspended;
    }

    public function setIsSuspended(bool $isSuspended): self
    {
        $this->isSuspended = $isSuspended;

        return $this;
    }

    public function getTeam(): ?Team
    {
        return $this->team;
    }

    public function setTeam(?Team $team): self
    {
        $this->team = $team;

        return $this;
    }

    public function getFullName(): string
    {
        return sprintf('%s %s', $this->firstName, $this->lastName);
    }
}

