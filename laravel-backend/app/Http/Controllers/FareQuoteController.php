<?php

namespace App\Http\Controllers;

use App\Models\FareRecommendation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FareQuoteController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $data = $request->validate([
            'distance' => ['required', 'numeric', 'between:0,2000'],
            'version' => ['required', 'integer', 'min:1'],
        ]);
        $recommendation = FareRecommendation::current();
        abort_if($recommendation->version !== (int) $data['version'], 409, 'La tarifa recomendada cambió. Recarga la página y calcula la ruta de nuevo.');
        $fare = $recommendation->quote((float) $data['distance']);
        abort_if($fare > 1000000, 422, 'La tarifa calculada supera el límite permitido.');

        return response()->json(['fare' => $fare, 'version' => $recommendation->version]);
    }
}
