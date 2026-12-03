<?php

namespace App\Support;

use App\Models\User;

final class LegalDocuments
{
    public static function enabled(): bool
    {
        return (bool) config('legal.enabled');
    }

    public static function configured(): bool
    {
        return filled(config('legal.version')) && filled(config('legal.terms')) && filled(config('legal.privacy'));
    }

    public static function fingerprint(): string
    {
        return hash('sha256', json_encode([
            config('legal.version'), config('legal.terms'), config('legal.privacy'),
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    public static function acceptedBy(User $user): bool
    {
        return $user->legalAcceptances()->where('fingerprint', self::fingerprint())->exists();
    }

    public static function record(User $user): void
    {
        $user->legalAcceptances()->firstOrCreate(
            ['fingerprint' => self::fingerprint()],
            [
                'version' => config('legal.version'),
                'terms' => config('legal.terms'),
                'privacy' => config('legal.privacy'),
                'accepted_at' => now(),
            ]
        );
    }

    public static function onboardingRoute(User $user): ?string
    {
        if ($user->role !== 'driver') {
            return null;
        }

        if (!$user->driverSettings?->hasVehicleDetails()) {
            return 'altoque.vehicle.edit';
        }

        return $user->hasSubmittedLicense() ? null : 'altoque.documents';
    }
}
