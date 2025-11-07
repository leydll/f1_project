<?php

namespace App\Service;

use App\Entity\Driver;
use App\Entity\Infraction;
use App\Entity\Team;
use App\Repository\DriverRepository;
use App\Repository\TeamRepository;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class InfractionService
{
    public function __construct(
        private readonly TeamRepository $teamRepository,
        private readonly DriverRepository $driverRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly DriverSuspensionService $driverSuspensionService,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function createFromPayload(array $payload): Infraction
    {
        $type = $this->extractType($payload['type'] ?? null);
        $team = $this->resolveTeam($payload['teamId'] ?? null);
        $driver = $this->resolveDriver($payload['driverId'] ?? null, $team);
        $issuedAt = $this->extractIssuedAt($payload['issuedAt'] ?? null);
        $raceName = $this->requireNonEmptyString($payload['raceName'] ?? null, 'Le nom de la course est requis.');
        $description = $this->requireNonEmptyString($payload['description'] ?? null, 'La description de l\'infraction est requise.');

        $penaltyPoints = null;
        $fineAmount = null;

        $requiresPenalty = \in_array($type, [Infraction::TYPE_PENALTY, Infraction::TYPE_MIXED], true);
        $requiresFine = \in_array($type, [Infraction::TYPE_FINE, Infraction::TYPE_MIXED], true);

        if ($requiresPenalty) {
            $penaltyPoints = $this->extractPositiveInt($payload['penaltyPoints'] ?? null, 'Les points de pénalité doivent être un entier positif.');

            if ($driver instanceof Driver) {
                $driver->decreaseLicensePoints($penaltyPoints);
                $this->driverSuspensionService->evaluate($driver);
            }
        } elseif (isset($payload['penaltyPoints'])) {
            $penaltyPoints = $this->extractPositiveInt($payload['penaltyPoints'], 'Les points de pénalité doivent être un entier positif.');
        }

        if ($requiresFine) {
            $fineAmount = $this->extractPositiveAmount($payload['fineAmount'] ?? null);
        } elseif (isset($payload['fineAmount'])) {
            $fineAmount = $this->extractPositiveAmount($payload['fineAmount']);
        }

        $infraction = (new Infraction())
            ->setType($type)
            ->setTeam($team)
            ->setDriver($driver)
            ->setRaceName($raceName)
            ->setDescription($description)
            ->setIssuedAt($issuedAt)
            ->setPenaltyPoints($penaltyPoints)
            ->setFineAmount($fineAmount);

        $this->entityManager->persist($infraction);
        $this->entityManager->flush();

        $this->logger->info('Infraction créée', [
            'type' => $type->value,
            'team' => $team->getId(),
            'driver' => $driver?->getId(),
            'issuedAt' => $issuedAt->format(DateTimeImmutable::ATOM),
        ]);

        return $infraction;
    }

    private function extractType(mixed $value): string
    {
        if (!\is_string($value)) {
            throw new \InvalidArgumentException('Le type d\'infraction doit être une chaîne de caractères.');
        }

        $normalized = strtolower(trim($value));

        if (!\in_array($normalized, Infraction::getAvailableTypes(), true)) {
            throw new \InvalidArgumentException(sprintf('Type d\'infraction "%s" invalide.', $value));
        }

        return $normalized;
    }

    private function resolveTeam(mixed $teamId): Team
    {
        if (!\is_int($teamId)) {
            throw new \InvalidArgumentException('L\'identifiant de l\'écurie doit être un entier.');
        }

        $team = $this->teamRepository->find($teamId);

        if (null === $team) {
            throw new \InvalidArgumentException('Écurie introuvable.');
        }

        return $team;
    }

    private function resolveDriver(mixed $driverId, Team $team): ?Driver
    {
        if (null === $driverId) {
            return null;
        }

        if (!\is_int($driverId)) {
            throw new \InvalidArgumentException('L\'identifiant du pilote doit être un entier.');
        }

        $driver = $this->driverRepository->find($driverId);

        if (null === $driver || $driver->getTeam()?->getId() !== $team->getId()) {
            throw new \InvalidArgumentException('Pilote introuvable pour cette écurie.');
        }

        return $driver;
    }

    private function extractIssuedAt(mixed $value): DateTimeImmutable
    {
        if (null === $value) {
            return new DateTimeImmutable();
        }

        if ($value instanceof DateTimeImmutable) {
            return $value;
        }

        if (!\is_string($value)) {
            throw new \InvalidArgumentException('La date d\'émission doit être une chaîne de caractères au format valide.');
        }

        try {
            return new DateTimeImmutable($value);
        } catch (\Exception $exception) {
            throw new \InvalidArgumentException('Format de date invalide.');
        }
    }

    private function requireNonEmptyString(mixed $value, string $errorMessage): string
    {
        if (!\is_string($value) || '' === trim($value)) {
            throw new \InvalidArgumentException($errorMessage);
        }

        return trim($value);
    }

    private function extractPositiveInt(mixed $value, string $errorMessage): int
    {
        if (!\is_int($value) || $value <= 0) {
            throw new \InvalidArgumentException($errorMessage);
        }

        return $value;
    }

    private function extractPositiveAmount(mixed $value): string
    {
        if (!\is_numeric($value)) {
            throw new \InvalidArgumentException('Le montant de l\'amende doit être un nombre.');
        }

        $amount = (float) $value;

        if ($amount <= 0) {
            throw new \InvalidArgumentException('Le montant de l\'amende doit être strictement positif.');
        }

        return number_format($amount, 2, '.', '');
    }
}


