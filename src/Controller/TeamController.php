<?php

namespace App\Controller;

use App\Repository\DriverRepository;
use App\Repository\TeamRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/teams', name: 'api_teams_')]
class TeamController extends AbstractController
{
    #[Route('', name: 'list', methods: ['GET'])]
    public function list(TeamRepository $teamRepository): JsonResponse
    {
        $teams = $teamRepository->findAll();

        $data = array_map(static function ($team) {
            $drivers = [];

            foreach ($team->getDrivers() as $driver) {
                $drivers[] = [
                    'id' => $driver->getId(),
                    'firstName' => $driver->getFirstName(),
                    'lastName' => $driver->getLastName(),
                    'role' => $driver->getRole()->value,
                    'licensePoints' => $driver->getLicensePoints(),
                    'isSuspended' => $driver->isSuspended(),
                    'startedAt' => $driver->getStartedAt()?->format('Y-m-d'),
                ];
            }

            return [
                'id' => $team->getId(),
                'name' => $team->getName(),
                'engine' => $team->getEngine()->getBrand(),
                'drivers' => $drivers,
            ];
        }, $teams);

        return $this->json($data);
    }

    #[Route('/{id}/drivers/{driverId}', name: 'update_driver', requirements: ['id' => '\\d+', 'driverId' => '\\d+'], methods: ['PATCH'])]
    public function updateDriver(
        int $id,
        int $driverId,
        Request $request,
        TeamRepository $teamRepository,
        DriverRepository $driverRepository,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        $team = $teamRepository->find($id);

        if (null === $team) {
            return $this->json(['message' => 'Écurie introuvable.'], Response::HTTP_NOT_FOUND);
        }

        $driver = $driverRepository->find($driverId);

        if (null === $driver || $driver->getTeam()?->getId() !== $team->getId()) {
            return $this->json(['message' => 'Pilote introuvable pour cette écurie.'], Response::HTTP_NOT_FOUND);
        }

        $payload = json_decode($request->getContent(), true);

        if (!\is_array($payload)) {
            return $this->json(['message' => 'Corps de requête invalide.'], Response::HTTP_BAD_REQUEST);
        }

        if (isset($payload['firstName'])) {
            if (!\is_string($payload['firstName']) || '' === trim($payload['firstName'])) {
                return $this->json(['message' => 'Le prénom doit être une chaîne non vide.'], Response::HTTP_BAD_REQUEST);
            }
            $driver->setFirstName($payload['firstName']);
        }

        if (isset($payload['lastName'])) {
            if (!\is_string($payload['lastName']) || '' === trim($payload['lastName'])) {
                return $this->json(['message' => 'Le nom doit être une chaîne non vide.'], Response::HTTP_BAD_REQUEST);
            }
            $driver->setLastName($payload['lastName']);
        }

        if (isset($payload['licensePoints'])) {
            if (!\is_int($payload['licensePoints'])) {
                return $this->json(['message' => 'Les points de licence doivent être un entier.'], Response::HTTP_BAD_REQUEST);
            }

            $driver->setLicensePoints($payload['licensePoints']);
        }

        if (isset($payload['startedAt'])) {
            if (!\is_string($payload['startedAt'])) {
                return $this->json(['message' => 'La date de début doit être une chaîne valide (YYYY-MM-DD).'], Response::HTTP_BAD_REQUEST);
            }

            $date = \DateTimeImmutable::createFromFormat('Y-m-d', $payload['startedAt']);

            if (false === $date) {
                return $this->json(['message' => 'Format de date invalide (attendu YYYY-MM-DD).'], Response::HTTP_BAD_REQUEST);
            }

            $driver->setStartedAt($date);
        }

        if (isset($payload['isSuspended'])) {
            if (!\is_bool($payload['isSuspended'])) {
                return $this->json(['message' => 'Le statut suspendu doit être un booléen.'], Response::HTTP_BAD_REQUEST);
            }

            $driver->setIsSuspended($payload['isSuspended']);
        }

        $entityManager->flush();

        return $this->json([
            'id' => $driver->getId(),
            'firstName' => $driver->getFirstName(),
            'lastName' => $driver->getLastName(),
            'role' => $driver->getRole(),
            'licensePoints' => $driver->getLicensePoints(),
            'isSuspended' => $driver->isSuspended(),
            'startedAt' => $driver->getStartedAt()?->format('Y-m-d'),
        ], Response::HTTP_OK);
    }
}

