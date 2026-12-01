<?php

namespace App\Http\Controllers;

use App\Services\DestinationSuggestionService;
use App\Services\VoiceTranscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class AltoqueController extends Controller
{
    private const AUDIO_MIME_TYPES = ['audio/webm', 'audio/mp4', 'audio/ogg', 'audio/wav', 'audio/x-wav', 'audio/mpeg'];
    private const MAX_AUDIO_BYTES = 5 * 1024 * 1024;

    public function destinationSuggestions(Request $request, DestinationSuggestionService $suggestions): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));
        if (mb_strlen($query) < 3 || mb_strlen($query) > 120) {
            return response()->json(['success' => true, 'suggestions' => []]);
        }

        $latitude = filter_var($request->query('lat'), FILTER_VALIDATE_FLOAT);
        $longitude = filter_var($request->query('lon'), FILTER_VALIDATE_FLOAT);
        if ($latitude === false || $latitude < -90 || $latitude > 90) {
            $latitude = -13.53195;
        }
        if ($longitude === false || $longitude < -180 || $longitude > 180) {
            $longitude = -71.96746;
        }

        $result = $suggestions->suggest($query, (float) $latitude, (float) $longitude);
        $result['suggestions'] = array_slice($result['suggestions'] ?? [], 0, 4);

        return response()->json(['success' => true] + $result);
    }

    public function transcribeDestination(Request $request, VoiceTranscriptionService $transcription): JsonResponse
    {
        if (!filled(config('services.xai.key'))) {
            return response()->json(['success' => false, 'message' => 'La búsqueda por voz aún no está configurada.'], 503);
        }

        $audio = $request->file('audio');
        if ($audio === null || !$audio->isValid()) {
            return response()->json(['success' => false, 'message' => 'No se recibió una grabación válida.'], 400);
        }

        $size = (int) $audio->getSize();
        if ($size < 1 || $size > self::MAX_AUDIO_BYTES) {
            return response()->json(['success' => false, 'message' => 'La grabación debe ser menor de 5 MB.'], 413);
        }

        $mimeType = (string) $audio->getMimeType();
        if ($mimeType === 'video/webm') {
            $mimeType = 'audio/webm';
        }
        if (!in_array($mimeType, self::AUDIO_MIME_TYPES, true)) {
            return response()->json(['success' => false, 'message' => 'Formato de audio no compatible.'], 415);
        }

        try {
            $text = $transcription->transcribe($audio->getRealPath(), $mimeType);
        } catch (RuntimeException $error) {
            Log::warning('Destination transcription failed.', ['error' => $error->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'No se pudo transcribir. Intenta escribir el destino.',
            ], 502);
        }

        return response()->json(['success' => true, 'text' => $text]);
    }
}
