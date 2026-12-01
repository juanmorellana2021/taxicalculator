<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FareRecommendation extends Model
{
    protected $fillable = ['rates', 'version', 'meter_version'];

    protected function casts(): array
    {
        return ['rates' => 'array', 'version' => 'integer', 'meter_version' => 'integer'];
    }

    public static function current(): self
    {
        return static::query()->findOrFail(1);
    }

    public static function rules(string $prefix = ''): array
    {
        return [
            $prefix.'baseFare' => ['required', 'numeric', 'between:0,10000'],
            $prefix.'perKmRate' => ['required', 'numeric', 'between:0,10000'],
            $prefix.'waitingRate' => ['required', 'numeric', 'between:0,10000'],
            $prefix.'airportFee' => ['required', 'numeric', 'between:0,10000'],
            $prefix.'terrainFactor' => ['required', 'numeric', 'in:1,1.2,1.5,1.8'],
            $prefix.'tripType' => ['required', 'in:standard,airport,night,long'],
            $prefix.'fuelFactor' => ['required', 'numeric', 'between:0.01,99.99'],
            $prefix.'nightMultiplier' => ['required', 'numeric', 'between:1,99.99'],
            $prefix.'waitingMinutes' => ['required', 'integer', 'between:0,65535'],
        ];
    }

    public function quote(float $distance): float
    {
        $r = $this->rates;
        $distanceCharge = $distance * $r['perKmRate'] * $r['fuelFactor'];
        $terrainCharge = $distanceCharge * ($r['terrainFactor'] - 1);
        $waitingCharge = $r['waitingMinutes'] * $r['waitingRate'];
        $extra = $r['tripType'] === 'airport' ? $r['airportFee'] : ($r['tripType'] === 'night' ? $r['airportFee'] * 0.5 : 0);

        return round(($r['baseFare'] + $distanceCharge + $terrainCharge + $waitingCharge + $extra) * $r['nightMultiplier'], 2);
    }
}
