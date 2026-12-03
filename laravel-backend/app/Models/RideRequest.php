<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RideRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'passenger_id',
        'driver_id',
        'pickup_label',
        'destination_label',
        'pickup_latitude',
        'pickup_longitude',
        'destination_latitude',
        'destination_longitude',
        'distance_km',
        'duration_minutes',
        'fare_estimate',
        'commission_amount',
        'driver_net_amount',
        'referrer_id',
        'referral_commission_amount',
        'driver_circuit_board',
        'is_circuit_ride',
        'circuit_level',
        'circuit_stops',
        'circuit_stops_completed',
        'status',
        'accepted_at',
        'started_at',
        'completed_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'pickup_latitude' => 'decimal:7',
            'pickup_longitude' => 'decimal:7',
            'destination_latitude' => 'decimal:7',
            'destination_longitude' => 'decimal:7',
            'distance_km' => 'decimal:2',
            'duration_minutes' => 'integer',
            'fare_estimate' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'driver_net_amount' => 'decimal:2',
            'referral_commission_amount' => 'decimal:2',
            'is_circuit_ride' => 'boolean',
            'circuit_level' => 'integer',
            'circuit_stops' => 'array',
            'circuit_stops_completed' => 'integer',
            'accepted_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function passenger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'passenger_id');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(RideMessage::class);
    }

    public function offers(): HasMany
    {
        return $this->hasMany(RideOffer::class);
    }
}
