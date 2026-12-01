<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Friendship extends Model
{
    protected $fillable = ['requester_id', 'addressee_id', 'blocked_by_id', 'pair_key', 'status', 'responded_at'];

    protected function casts(): array
    {
        return ['responded_at' => 'datetime'];
    }

    public static function pairKey(int $first, int $second): string
    {
        return min($first, $second).'-'.max($first, $second);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function addressee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'addressee_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(FriendMessage::class);
    }

    public function includes(int $userId): bool
    {
        return $this->requester_id === $userId || $this->addressee_id === $userId;
    }

    public function otherUserId(int $userId): int
    {
        return $this->requester_id === $userId ? $this->addressee_id : $this->requester_id;
    }
}
