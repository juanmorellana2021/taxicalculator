<?php

namespace App\Http\Controllers;

use App\Models\DriverSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DriverVehicleController extends Controller
{
    public function edit(Request $request): View
    {
        abort_unless($request->user()->role === 'driver', 403);

        return view('altoque.vehicle', ['vehicle' => $request->user()->driverSettings]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'driver', 403);
        $data = $request->validate(DriverSetting::vehicleRules());
        $request->user()->driverSettings()->firstOrCreate()->update($data);
        $request->user()->unsetRelation('driverSettings');

        return redirect()->route('altoque.vehicle.edit')->with('status', 'Datos del vehículo guardados.');
    }
}
