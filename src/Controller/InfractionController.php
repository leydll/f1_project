<?php

namespace App\Controller;

use App\Entity\Infraction;
use App\Repository\InfractionRepository;
use App\Service\InfractionService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/infractions', name: 'api_infractions_')]
class InfractionController extends AbstractController
{
    public function __construct(private readonly InfractionRepository $infractionRepository)
    {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        try {
            $criteria = [
                'team' => $this->sanitizeInt($request->query->get('team')),
                'driver' => $this->sanitizeInt($request->query->get('driver')),
                'date' => $this->sanitizeDate($request->query->get('date')),
            ];
        } catch (\InvalidArgumentException $exception) {
            return $this->json(['message' => $exception->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        $infractions = $this->infractionRepository->searchWithFilters(array_filter($criteria, static fn ($value) => null !== $value));

        $data = array_map(fn (Infraction $infraction): array => $this->transformInfraction($infraction), $infractions);

        return $this->json($data, Response::HTTP_OK);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function create(Request $request, InfractionService $infractionService): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);

        if (!\is_array($payload)) {
            return $this->json(['message' => 'Corps de requête JSON invalide.'], Response::HTTP_BAD_REQUEST);
        }

        try {
            $infraction = $infractionService->createFromPayload($payload);
        } catch (\InvalidArgumentException $exception) {
            return $this->json(['message' => $exception->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        return $this->json($this->transformInfraction($infraction), Response::HTTP_CREATED);
    }

    private function sanitizeInt(mixed $value): ?int
    {
        if (null === $value || '' === $value) {
            return null;
        }

        if (false === filter_var($value, FILTER_VALIDATE_INT)) {
            throw new \InvalidArgumentException('Les filtres numérique doivent être des entiers.');
        }

        return (int) $value;
    }

    private function sanitizeDate(mixed $value): ?\DateTimeImmutable
    {
        if (null === $value || '' === $value) {
            return null;
        }

        if (!\is_string($value)) {
            throw new \InvalidArgumentException('Le filtre de date doit être une chaîne (YYYY-MM-DD).');
        }

        $date = \DateTimeImmutable::createFromFormat('Y-m-d', $value);

        if (false === $date) {
            throw new \InvalidArgumentException('Format de date invalide (attendu YYYY-MM-DD).');
        }

        return $date;
    }

    private function transformInfraction(Infraction $infraction): array
    {
        $driver = $infraction->getDriver();

        return [
            'id' => $infraction->getId(),
            'type' => $infraction->getType(),
            'penaltyPoints' => $infraction->getPenaltyPoints(),
            'fineAmount' => null !== $infraction->getFineAmount() ? (float) $infraction->getFineAmount() : null,
            'raceName' => $infraction->getRaceName(),
            'issuedAt' => $infraction->getIssuedAt()?->format('c'),
            'description' => $infraction->getDescription(),
            'team' => [
                'id' => $infraction->getTeam()->getId(),
                'name' => $infraction->getTeam()->getName(),
            ],
            'driver' => null !== $driver ? [
                'id' => $driver->getId(),
                'firstName' => $driver->getFirstName(),
                'lastName' => $driver->getLastName(),
            ] : null,
        ];
    }
}


