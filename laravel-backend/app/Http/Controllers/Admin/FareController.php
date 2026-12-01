<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FareRecommendation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FareController extends Controller
{
    public function edit(): View
    {
        return view('admin.fares', ['recommendation' => FareRecommendation::current()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate(FareRecommendation::rules());
        DB::transaction(function () use ($validated): void {
            $recommendation = FareRecommendation::query()->lockForUpdate()->findOrFail(1);
            $old = $recommendation->rates;
            $rates = [];
            foreach ($validated as $key => $value) {
                $rates[$key] = $key === 'tripType' ? $value : (float) $value;
            }
            if ($rates != $old) {
                if ($rates['baseFare'] != $old['baseFare'] || $rates['perKmRate'] != $old['perKmRate']) {
                    $recommendation->meter_version++;
                }
                $recommendation->rates = $rates;
                $recommendation->version++;
                $recommendation->save();
            }
        });

        return redirect()->route('admin.fares.edit')->with('status', 'Tarifas recomendadas guardadas.');
    }
}
