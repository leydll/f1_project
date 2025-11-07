<?php

namespace App\Entity;

use App\Repository\InfractionRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: InfractionRepository::class)]
class Infraction
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public const TYPE_PENALTY = 'penalty';
    public const TYPE_FINE = 'fine';
    public const TYPE_MIXED = 'mixed';

    #[ORM\Column(length: 20)]
    private string $type = self::TYPE_PENALTY;

    #[ORM\Column(nullable: true)]
    private ?int $penaltyPoints = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $fineAmount = null;

    #[ORM\Column(length: 255)]
    private ?string $raceName = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $issuedAt = null;

    #[ORM\Column(type: 'text')]
    private ?string $description = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Team $team = null;

    #[ORM\ManyToOne]
    private ?Driver $driver = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public static function getAvailableTypes(): array
    {
        return [self::TYPE_PENALTY, self::TYPE_FINE, self::TYPE_MIXED];
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $normalized = strtolower(trim($type));

        if (!\in_array($normalized, self::getAvailableTypes(), true)) {
            throw new \InvalidArgumentException(sprintf('Type d\'infraction "%s" invalide.', $type));
        }

        $this->type = $normalized;

        return $this;
    }

    public function getPenaltyPoints(): ?int
    {
        return $this->penaltyPoints;
    }

    public function setPenaltyPoints(?int $penaltyPoints): self
    {
        $this->penaltyPoints = $penaltyPoints;

        return $this;
    }

    public function getFineAmount(): ?string
    {
        return $this->fineAmount;
    }

    public function setFineAmount(?string $fineAmount): self
    {
        $this->fineAmount = $fineAmount;

        return $this;
    }

    public function getRaceName(): ?string
    {
        return $this->raceName;
    }

    public function setRaceName(string $raceName): self
    {
        $this->raceName = $raceName;

        return $this;
    }

    public function getIssuedAt(): ?\DateTimeImmutable
    {
        return $this->issuedAt;
    }

    public function setIssuedAt(\DateTimeImmutable $issuedAt): self
    {
        $this->issuedAt = $issuedAt;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function getTeam(): ?Team
    {
        return $this->team;
    }

    public function setTeam(Team $team): self
    {
        $this->team = $team;

        return $this;
    }

    public function getDriver(): ?Driver
    {
        return $this->driver;
    }

    public function setDriver(?Driver $driver): self
    {
        $this->driver = $driver;

        return $this;
    }

    public function isTargetingDriver(): bool
    {
        return null !== $this->driver;
    }
}

