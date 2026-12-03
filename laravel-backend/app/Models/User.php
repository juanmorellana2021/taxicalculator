<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail as MustVerifyEmailContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use App\Notifications\AccountPasswordReset;

class User extends Authenticatable implements MustVerifyEmailContract
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, MustVerifyEmailTrait;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'role',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'driver_documents_due_at' => 'datetime',
            'is_admin' => 'boolean',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (User $user) {
            if ($user->role === 'driver' && $user->driver_documents_due_at === null) {
                $user->driver_documents_due_at = now()->addDays(30);
            }
        });
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new AccountPasswordReset($token));
    }

    public function commissionFreeUntil(): ?Carbon
    {
        $limit = (int) config('altoque_wallet.free_commission_driver_limit');
        if ($this->role !== 'driver' || $limit <= 0 || !$this->created_at) {
            return null;
        }

        $firstDriverIds = static::query()
            ->where('role', 'driver')
            ->orderBy('created_at')
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id');

        if (!$firstDriverIds->contains($this->id)) {
            return null;
        }

        $until = $this->created_at->copy()->addDays((int) config('altoque_wallet.free_commission_days'));

        return now()->lt($until) ? $until : null;
    }

    public function driverSettings(): HasOne
    {
        return $this->hasOne(DriverSetting::class);
    }

    public function preferences(): HasOne
    {
        return $this->hasOne(UserPreference::class);
    }

    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class);
    }

    public function passengerRideRequests(): HasMany
    {
        return $this->hasMany(RideRequest::class, 'passenger_id');
    }

    public function driverRideRequests(): HasMany
    {
        return $this->hasMany(RideRequest::class, 'driver_id');
    }

    public function verificationChallenges(): HasMany
    {
        return $this->hasMany(VerificationChallenge::class);
    }

    public function circuitProfile(): HasOne
    {
        return $this->hasOne(CircuitProfile::class);
    }

    public function circuitXpEntries(): HasMany
    {
        return $this->hasMany(CircuitXpEntry::class);
    }

    public function payoutAccount(): HasOne
    {
        return $this->hasOne(DriverPayoutAccount::class);
    }

    public function driverDocuments(): HasMany
    {
        return $this->hasMany(DriverDocument::class);
    }

    public function hasSubmittedLicense(bool $lockForUpdate = false): bool
    {
        $query = $this->driverDocuments()->submittedLicense();

        return $lockForUpdate ? $query->lockForUpdate()->first() !== null : $query->exists();
    }

    public function clientBook(): HasMany
    {
        return $this->hasMany(DriverClient::class, 'driver_id');
    }

    public function driverLinks(): HasMany
    {
        return $this->hasMany(DriverClient::class, 'passenger_id');
    }

    public function legalAcceptances(): HasMany
    {
        return $this->hasMany(LegalAcceptance::class);
    }

    public function inboxMessages(): HasMany
    {
        return $this->hasMany(UserMessage::class, 'recipient_id');
    }
}
