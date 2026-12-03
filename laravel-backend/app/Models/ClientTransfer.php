<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientTransfer extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_DECLINED = 'declined';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = ['driver_client_id', 'from_driver_id', 'to_driver_id', 'price', 'status', 'responded_at'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'responded_at' => 'datetime'];
    }

    public function link(): BelongsTo
    {
        return $this->belongsTo(DriverClient::class, 'driver_client_id');
    }

    public function fromDriver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_driver_id');
    }

    public function toDriver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_driver_id');
    }
}
