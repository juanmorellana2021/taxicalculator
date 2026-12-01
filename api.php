<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Services\DestinationSuggestionService;
use App\Services\VoiceTranscriptionService;
use App\Services\VerificationService;

require_once __DIR__ . '/app/Services/DestinationSuggestionService.php';
require_once __DIR__ . '/app/Services/VoiceTranscriptionService.php';
require_once __DIR__ . '/app/Services/VerificationService.php';
require_once __DIR__ . '/app/Controllers/AuthController.php';

ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
]);
session_start();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

$action = $_GET['action'] ?? '';

if ($action === 'destination-suggestions') {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        header('Allow: GET');
        respond(['success' => false, 'message' => 'Método no permitido.'], 405);
    }

    $query = trim((string) ($_GET['q'] ?? ''));
    if (strlen($query) < 3 || strlen($query) > 120) {
        respond(['success' => true, 'suggestions' => []]);
    }

    $latitude = filter_var($_GET['lat'] ?? null, FILTER_VALIDATE_FLOAT);
    $longitude = filter_var($_GET['lon'] ?? null, FILTER_VALIDATE_FLOAT);
    if ($latitude === false || $latitude < -90 || $latitude > 90) {
        $latitude = -13.53195;
    }
    if ($longitude === false || $longitude < -180 || $longitude > 180) {
        $longitude = -71.96746;
    }

    $now = microtime(true);
    if (($now - (float) ($_SESSION['last_destination_suggestion'] ?? 0)) < 0.25) {
        respond(['success' => false, 'message' => 'Espera un momento antes de buscar de nuevo.'], 429);
    }
    $_SESSION['last_destination_suggestion'] = $now;
    session_write_close();

    $result = (new DestinationSuggestionService())->suggest($query, (float) $latitude, (float) $longitude);
    $result['suggestions'] = array_slice($result['suggestions'] ?? [], 0, 4);
    respond(['success' => true] + $result);
}

if ($action === 'transcribe-destination') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        respond(['success' => false, 'message' => 'Método no permitido.'], 405);
    }

    $xaiKeyPath = __DIR__ . DIRECTORY_SEPARATOR . '.xai.secure';
    if (!is_file($xaiKeyPath) || !is_readable($xaiKeyPath)) {
        respond(['success' => false, 'message' => 'La búsqueda por voz aún no está configurada.'], 503);
    }

    $now = microtime(true);
    if (($now - (float) ($_SESSION['last_voice_transcription'] ?? 0)) < 2) {
        respond(['success' => false, 'message' => 'Espera un momento antes de grabar de nuevo.'], 429);
    }
    $_SESSION['last_voice_transcription'] = $now;
    session_write_close();

    $audio = $_FILES['audio'] ?? null;
    if (!is_array($audio) || ($audio['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        respond(['success' => false, 'message' => 'No se recibió una grabación válida.'], 400);
    }
    if (($audio['size'] ?? 0) < 1 || $audio['size'] > 5 * 1024 * 1024) {
        respond(['success' => false, 'message' => 'La grabación debe ser menor de 5 MB.'], 413);
    }

    $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($audio['tmp_name']);
    if ($mimeType === 'video/webm') {
        $mimeType = 'audio/webm';
    }
    $allowedAudioTypes = ['audio/webm', 'audio/mp4', 'audio/ogg', 'audio/wav', 'audio/x-wav', 'audio/mpeg'];
    if (!in_array($mimeType, $allowedAudioTypes, true)) {
        respond(['success' => false, 'message' => 'Formato de audio no compatible.'], 415);
    }

    try {
        $text = (new VoiceTranscriptionService())->transcribe($audio['tmp_name'], $mimeType);
        respond(['success' => true, 'text' => $text]);
    } catch (RuntimeException $error) {
        error_log('Destination transcription failed: ' . $error->getMessage());
        respond(['success' => false, 'message' => 'No se pudo transcribir. Intenta escribir el destino.'], 502);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(['success' => false, 'message' => 'Método no permitido.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    respond(['success' => false, 'message' => 'Solicitud inválida.'], 400);
}

$controller = new AuthController(new VerificationService());

if ($action === 'send-code') {
    $result = $controller->sendVerificationCode($input);
    respond($result, $result['success'] ? 200 : 400);
}

if ($action === 'verify-code') {
    $result = $controller->verifyCode($input);
    if ($result['success']) {
        session_regenerate_id(true);
        $_SESSION['authenticated_user'] = $result['user'];
    }
    respond($result, $result['success'] ? 200 : 400);
}

respond(['success' => false, 'message' => 'Acción no encontrada.'], 404);