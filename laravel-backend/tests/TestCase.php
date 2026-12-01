<?php

namespace Tests;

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
}
