<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserPreference extends Model
{
    protected $fillable = ['theme', 'driver_rates', 'meter_version_seen', 'circuit_level_seen'];

    protected function casts(): array
    {
        return ['driver_rates' => 'array', 'meter_version_seen' => 'integer', 'circuit_level_seen' => 'integer'];
    }
}
