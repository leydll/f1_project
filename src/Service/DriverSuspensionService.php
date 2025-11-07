<?php

namespace App\Service;

use App\Entity\Driver;

class DriverSuspensionService
{
    public function evaluate(Driver $driver): void
    {
        $driver->setIsSuspended($driver->getLicensePoints() < 12);
    }
}


