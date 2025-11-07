<?php

namespace App\DataFixtures;

use App\Entity\Driver;
use App\Entity\Engine;
use App\Entity\Infraction;
use App\Entity\Team;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private readonly UserPasswordHasherInterface $passwordHasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $admin = (new User())
        ->setEmail('admin@example.com')
    ->setRoles(['ROLE_ADMIN']);
    $hashedPassword = $this->passwordHasher->hashPassword($admin, 'adminpass');
    $admin->setPassword($hashedPassword);

        $manager->persist($admin);

        $enginesData = ['Mercedes', 'Ferrari', 'Honda'];
        $engines = [];

        foreach ($enginesData as $brand) {
            $engine = (new Engine())->setBrand($brand);
            $manager->persist($engine);
            $engines[$brand] = $engine;
        }

        $teamsData = [
            ['name' => 'Silver Arrow', 'engine' => 'Mercedes'],
            ['name' => 'Scuderia', 'engine' => 'Ferrari'],
            ['name' => 'Rising Sun', 'engine' => 'Honda'],
        ];

        $driverTemplates = [
            [
                ['firstName' => 'Lewis', 'lastName' => 'Hamilton', 'role' => Driver::ROLE_TITULAIRE, 'startYear' => 2007],
                ['firstName' => 'George', 'lastName' => 'Russell', 'role' => Driver::ROLE_TITULAIRE, 'startYear' => 2019],
                ['firstName' => 'Nyck', 'lastName' => 'De Vries', 'role' => Driver::ROLE_RESERVISTE, 'startYear' => 2022],
            ],
            [
                ['firstName' => 'Charles', 'lastName' => 'Leclerc', 'role' => Driver::ROLE_TITULAIRE, 'startYear' => 2018],
                ['firstName' => 'Carlos', 'lastName' => 'Sainz', 'role' => Driver::ROLE_TITULAIRE, 'startYear' => 2015],
                ['firstName' => 'Oliver', 'lastName' => 'Bearman', 'role' => Driver::ROLE_RESERVISTE, 'startYear' => 2024],
            ],
            [
                ['firstName' => 'Max', 'lastName' => 'Verstappen', 'role' => Driver::ROLE_TITULAIRE, 'startYear' => 2015],
                ['firstName' => 'Sergio', 'lastName' => 'Perez', 'role' => Driver::ROLE_TITULAIRE, 'startYear' => 2011],
                ['firstName' => 'Liam', 'lastName' => 'Lawson', 'role' => Driver::ROLE_RESERVISTE, 'startYear' => 2023],
            ],
        ];

        $teams = [];

        foreach ($teamsData as $index => $teamData) {
            $team = (new Team())
                ->setName($teamData['name'])
                ->setEngine($engines[$teamData['engine']]);

            foreach ($driverTemplates[$index] as $driverData) {
                $driver = (new Driver())
                    ->setFirstName($driverData['firstName'])
                    ->setLastName($driverData['lastName'])
                    ->setRole($driverData['role'])
                    ->setStartedAt(new \DateTimeImmutable(sprintf('%d-03-01', $driverData['startYear'])));

                $team->addDriver($driver);
                $manager->persist($driver);
            }

            $manager->persist($team);
            $teams[] = $team;
        }

        $this->createSampleInfractions($manager, $teams);

        $manager->flush();
    }

    /**
     * @param list<Team> $teams
     */
    private function createSampleInfractions(ObjectManager $manager, array $teams): void
    {
        $firstTeam = $teams[0];
        $firstDriver = $firstTeam->getDrivers()->first();

        if ($firstDriver instanceof Driver) {
            $infraction = (new Infraction())
                ->setType(Infraction::TYPE_PENALTY)
                ->setTeam($firstTeam)
                ->setDriver($firstDriver)
                ->setRaceName('Grand Prix de Monaco')
                ->setDescription('Collision dans la chicane du port, pénalité de licence.')
                ->setIssuedAt(new \DateTimeImmutable('2025-05-26T15:30:00Z'))
                ->setPenaltyPoints(3);

            $firstDriver->decreaseLicensePoints(3);
            $firstDriver->setIsSuspended($firstDriver->getLicensePoints() < 12);

            $manager->persist($infraction);
        }

        $secondTeam = $teams[1];
        $infractionTeam = (new Infraction())
            ->setType(Infraction::TYPE_FINE)
            ->setTeam($secondTeam)
            ->setRaceName('Grand Prix d\'Italie')
            ->setDescription('Excès de vitesse dans la voie des stands.')
            ->setIssuedAt(new \DateTimeImmutable('2025-09-07T14:45:00Z'))
            ->setFineAmount('25000.00');

        $manager->persist($infractionTeam);
    }
}
