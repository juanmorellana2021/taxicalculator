<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverPayoutAccount extends Model
{
    protected $fillable = ['user_id', 'holder_name', 'bank_name', 'account_number', 'cci', 'yape_phone', 'plin_phone'];

    protected $hidden = ['account_number', 'cci', 'yape_phone', 'plin_phone'];

    protected function casts(): array
    {
        return [
            'account_number' => 'encrypted',
            'cci' => 'encrypted',
            'yape_phone' => 'encrypted',
            'plin_phone' => 'encrypted',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function mask(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return str_repeat('*', max(0, strlen($value) - 4)).substr($value, -4);
    }
}
