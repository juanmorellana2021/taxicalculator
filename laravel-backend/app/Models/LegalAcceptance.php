<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LegalAcceptance extends Model
{
    public $timestamps = false;

    protected $fillable = ['version', 'fingerprint', 'terms', 'privacy', 'accepted_at'];
}
