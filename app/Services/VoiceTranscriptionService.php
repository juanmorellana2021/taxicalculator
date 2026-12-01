<?php

namespace App\Services;

use CURLFile;
use RuntimeException;

class VoiceTranscriptionService
{
    public function transcribe(string $audioPath, string $mimeType): string
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('PHP cURL is unavailable.');
        }

        $keyPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.xai.secure';
        $keyContents = @file_get_contents($keyPath);
        $apiKey = is_string($keyContents) ? trim($keyContents) : '';
        if ($apiKey === '') {
            throw new RuntimeException('xAI key file is missing.');
        }

        $extension = match ($mimeType) {
            'audio/mp4' => 'mp4',
            'audio/ogg' => 'ogg',
            'audio/wav', 'audio/x-wav' => 'wav',
            'audio/mpeg' => 'mp3',
            default => 'webm',
        };
        $handle = curl_init('https://api.x.ai/v1/stt');
        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => [
                'model' => 'grok-voice-transcribe-2.0',
                'file' => new CURLFile($audioPath, $mimeType, 'destination-audio.' . $extension),
            ],
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Authorization: Bearer ' . $apiKey,
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 25,
        ]);

        $response = curl_exec($handle);
        $statusCode = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);

        if (!is_string($response) || $statusCode < 200 || $statusCode >= 300) {
            throw new RuntimeException('xAI transcription request failed.');
        }

        $data = json_decode($response, true);
        $text = is_array($data) ? trim((string) ($data['text'] ?? '')) : '';
        if ($text === '') {
            throw new RuntimeException('xAI returned an empty transcription.');
        }

        return $text;
    }
}