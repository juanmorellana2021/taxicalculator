<?php

namespace App\Controllers;

use App\Services\VerificationService;

class AuthController
{
    private VerificationService $verificationService;

    public function __construct(VerificationService $verificationService)
    {
        $this->verificationService = $verificationService;
    }

    public function sendVerificationCode(array $input): array
    {
        $channel = ($input['channel'] ?? '') === 'email' ? 'email' : 'whatsapp';
        $destination = trim((string) ($input['destination'] ?? ''));
        if ($destination === '') {
            return [
                'success' => false,
                'message' => $channel === 'email'
                    ? 'El correo electrónico es obligatorio.'
                    : 'El número de teléfono es obligatorio.',
            ];
        }

        if ($channel === 'email') {
            if (!filter_var($destination, FILTER_VALIDATE_EMAIL)) {
                return ['success' => false, 'message' => 'Ingresa un correo electrónico válido.'];
            }
        } else {
            $destination = preg_replace('/\D+/', '', $destination);
            if (!is_string($destination) || strlen($destination) < 8 || strlen($destination) > 15 || $destination[0] === '0') {
                return ['success' => false, 'message' => 'Ingresa un número de WhatsApp válido con código de país.'];
            }
        }

        $code = $this->verificationService->generateCode();
        $sent = $channel === 'email'
            ? $this->verificationService->sendByEmail($destination, $code)
            : $this->verificationService->sendByWhatsApp($destination, $code);
        if (!$sent) {
            return [
                'success' => false,
                'message' => $channel === 'email'
                    ? 'No se pudo enviar el correo. Revisa la configuración del proveedor de email.'
                    : 'No se pudo enviar el código. Revisa la configuración de WhatsApp Business.',
            ];
        }

        $this->verificationService->storeCode($channel, $destination, $code);

        return [
            'success' => true,
            'message' => 'Código enviado correctamente.',
            'channel' => $channel,
            'destination' => $destination,
        ];
    }

    public function verifyCode(array $input): array
    {
        $channel = ($input['channel'] ?? '') === 'email' ? 'email' : 'whatsapp';
        $destination = trim((string) ($input['destination'] ?? ''));
        $code = trim((string) ($input['code'] ?? ''));

        if ($channel === 'whatsapp') {
            $destination = preg_replace('/\D+/', '', $destination) ?? '';
        }

        if ($destination === '' || !preg_match('/^\d{6}$/', $code)) {
            return [
                'success' => false,
                'message' => 'Faltan datos para verificar la cuenta.',
            ];
        }

        $valid = $this->verificationService->verifyCode($channel, $destination, $code);

        if (!$valid) {
            return [
                'success' => false,
                'message' => 'El código es inválido o ha expirado.',
            ];
        }

        return [
            'success' => true,
            'message' => 'Código verificado correctamente.',
            'user' => [
                'channel' => $channel,
                'destination' => $destination,
                'verified' => true,
            ],
        ];
    }
}
