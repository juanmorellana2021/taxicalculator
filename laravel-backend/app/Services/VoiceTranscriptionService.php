<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class VoiceTranscriptionService
{
    public function transcribe(string $audioPath, string $mimeType): string
    {
        $apiKey = (string) config('services.xai.key', '');
        if ($apiKey === '') {
            throw new RuntimeException('xAI key is missing.');
        }

        $extension = match ($mimeType) {
            'audio/mp4' => 'mp4',
            'audio/ogg' => 'ogg',
            'audio/wav', 'audio/x-wav' => 'wav',
            'audio/mpeg' => 'mp3',
            default => 'webm',
        };

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(25)
                ->attach('file', (string) file_get_contents($audioPath), 'destination-audio.' . $extension, ['Content-Type' => $mimeType])
                ->post('https://api.x.ai/v1/stt', ['model' => 'grok-voice-transcribe-2.0']);
        } catch (ConnectionException $error) {
            throw new RuntimeException('xAI transcription request failed.', 0, $error);
        }

        if (!$response->successful()) {
            throw new RuntimeException('xAI transcription request failed with status ' . $response->status() . '.');
        }

        $text = trim((string) $response->json('text', ''));
        if ($text === '') {
            throw new RuntimeException('xAI returned an empty transcription.');
        }

        return $text;
    }
}
