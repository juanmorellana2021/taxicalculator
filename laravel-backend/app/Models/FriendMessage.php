<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FriendMessage extends Model
{
    protected $fillable = ['friendship_id', 'sender_id', 'body'];

    public function friendship(): BelongsTo
    {
        return $this->belongsTo(Friendship::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
