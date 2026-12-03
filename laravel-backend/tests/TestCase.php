<?php

namespace Tests;

use App\Models\DriverDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function vehicleData(): array
    {
        return [
            'vehicle_type' => 'Sedán',
            'vehicle_make' => 'Toyota',
            'vehicle_model' => 'Corolla',
            'vehicle_year' => 2020,
            'vehicle_color' => 'Blanco',
        ];
    }

    protected function submitLicense(User $driver): DriverDocument
    {
        return $driver->driverDocuments()->create([
            'type' => 'license',
            'file_path' => 'driver-documents/test-license.pdf',
            'original_name' => 'test-license.pdf',
            'status' => DriverDocument::STATUS_PENDING,
        ]);
    }
}
