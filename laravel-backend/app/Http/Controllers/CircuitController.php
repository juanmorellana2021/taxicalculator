<?php

namespace App\Http\Controllers;

use App\Models\CircuitXpEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CircuitController extends Controller
{
    private const BOARDS = [
        'taxi_hunt' => ['label' => 'Taxi Hunt', 'description' => 'XP por viajes completados', 'available' => true],
        'city_control' => ['label' => 'City Control', 'description' => 'Puntos para tu distrito', 'available' => false],
        'circuit_trials' => ['label' => 'Circuit Time Trials', 'description' => 'Retos de ruta y habilidad', 'available' => false],
    ];

    public function index(Request $request): JsonResponse
    {
        return response()->json($this->circuitState($request));
    }

    public function join(Request $request): JsonResponse
    {
        $data = $request->validate([
            'board' => ['required', 'string', Rule::in(['taxi_hunt'])],
        ]);

        $request->user()->circuitProfile()->updateOrCreate([], [
            'selected_board' => $data['board'],
            'is_enabled' => true,
        ]);

        return response()->json(['success' => true, 'circuit' => $this->circuitState($request)]);
    }

    public function leave(Request $request): JsonResponse
    {
        $request->user()->circuitProfile()->updateOrCreate([], ['is_enabled' => false]);

        return response()->json(['success' => true, 'circuit' => $this->circuitState($request)]);
    }

    private function circuitState(Request $request): array
    {
        $user = $request->user();
        $profile = $user->circuitProfile;
        $totals = CircuitXpEntry::query()
            ->where('user_id', $user->id)
            ->selectRaw('board, SUM(xp) as total_xp')
            ->groupBy('board')
            ->pluck('total_xp', 'board');

        $boards = [];
        foreach (self::BOARDS as $key => $board) {
            $xp = (int) ($totals[$key] ?? 0);
            $currentLevel = CircuitXpEntry::levelForXp($xp);
            $unlockXp = config('circuit.level_unlock_xp', []);
            $levelStartXp = $unlockXp[$currentLevel] ?? 0;
            $nextLevelXp = $unlockXp[$currentLevel + 1] ?? null;
            $boardState = $board + [
                'xp' => $xp,
                'level' => $currentLevel,
                'progress_xp' => $nextLevelXp === null ? 100 : (int) round(($xp - $levelStartXp) * 100 / ($nextLevelXp - $levelStartXp)),
                'xp_to_next_level' => $nextLevelXp === null ? 0 : $nextLevelXp - $xp,
            ];

            if ($key === 'taxi_hunt') {
                $boardState['levels'] = [];
                $stops = config('circuit.boards.taxi_hunt.stops', []);
                foreach (config('circuit.boards.taxi_hunt.levels', []) as $level => $stopCount) {
                    $boardState['levels'][] = [
                        'level' => (int) $level,
                        'stop_count' => $stopCount,
                        'unlocked' => (int) $level <= $currentLevel,
                        'stops' => array_slice($stops, 0, $stopCount),
                    ];
                }
            }

            $boards[$key] = $boardState;
        }

        return [
            'enabled' => (bool) $profile?->is_enabled,
            'selected_board' => $profile?->selected_board,
            'boards' => $boards,
        ];
    }
}