<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'is_available',
        'current_latitude',
        'current_longitude',
        'location_updated_at',
        'base_fare',
        'per_km_rate',
        'waiting_rate',
        'airport_fee',
        'terrain_factor',
        'trip_type',
        'fuel_factor',
        'night_multiplier',
        'waiting_minutes',
        'vehicle_type',
        'vehicle_make',
        'vehicle_model',
        'vehicle_year',
        'vehicle_color',
    ];

    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
            'current_latitude' => 'decimal:7',
            'current_longitude' => 'decimal:7',
            'location_updated_at' => 'datetime',
            'base_fare' => 'decimal:2',
            'per_km_rate' => 'decimal:2',
            'waiting_rate' => 'decimal:2',
            'airport_fee' => 'decimal:2',
            'terrain_factor' => 'decimal:2',
            'fuel_factor' => 'decimal:2',
            'night_multiplier' => 'decimal:2',
            'waiting_minutes' => 'integer',
            'vehicle_year' => 'integer',
        ];
    }

    public static function vehicleRules(): array
    {
        return [
            'vehicle_type' => ['required', 'string', 'max:40'],
            'vehicle_make' => ['required', 'string', 'max:60'],
            'vehicle_model' => ['required', 'string', 'max:60'],
            'vehicle_year' => ['required', 'integer', 'between:1900,'.(now()->year + 1)],
            'vehicle_color' => ['required', 'string', 'max:40'],
        ];
    }

    public function hasVehicleDetails(): bool
    {
        return filled($this->vehicle_type) && filled($this->vehicle_make)
            && filled($this->vehicle_model) && filled($this->vehicle_year) && filled($this->vehicle_color);
    }

    public function vehicleDetails(): ?array
    {
        if (!$this->hasVehicleDetails()) {
            return null;
        }

        return [
            'type' => $this->vehicle_type,
            'make' => $this->vehicle_make,
            'model' => $this->vehicle_model,
            'year' => $this->vehicle_year,
            'color' => $this->vehicle_color,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}