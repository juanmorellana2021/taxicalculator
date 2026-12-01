<?php

namespace App\Services;

class VerificationService
{
    public function generateCode(): string
    {
        return str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    }

    public function storeCode(string $channel, string $destination, string $code): void
    {
        $_SESSION['verification_codes'][$channel . ':' . $destination] = [
            'code_hash' => password_hash($code, PASSWORD_DEFAULT),
            'created_at' => time(),
            'attempts' => 0,
        ];
    }

    public function sendByWhatsApp(string $phone, string $code): bool
    {
        $accessToken = getenv('WHATSAPP_ACCESS_TOKEN');
        $phoneNumberId = getenv('WHATSAPP_PHONE_NUMBER_ID');
        $templateName = getenv('WHATSAPP_TEMPLATE_NAME') ?: 'verification_code';
        $language = getenv('WHATSAPP_TEMPLATE_LANGUAGE') ?: 'es';
        $apiVersion = getenv('WHATSAPP_API_VERSION') ?: 'v23.0';

        if (!$accessToken || !$phoneNumberId || !function_exists('curl_init')) {
            return false;
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $phone,
            'type' => 'template',
            'template' => [
                'name' => $templateName,
                'language' => ['code' => $language],
                'components' => [[
                    'type' => 'body',
                    'parameters' => [[
                        'type' => 'text',
                        'text' => $code,
                    ]],
                ]],
            ],
        ];

        $handle = curl_init(sprintf(
            'https://graph.facebook.com/%s/%s/messages',
            rawurlencode($apiVersion),
            rawurlencode($phoneNumberId)
        ));
        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $accessToken,
                'Content-Type: application/json',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
        ]);

        $response = curl_exec($handle);
        $statusCode = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);

        return $response !== false && $statusCode >= 200 && $statusCode < 300;
    }

    public function sendByEmail(string $email, string $code): bool
    {
        $apiKey = getenv('RESEND_API_KEY');
        $fromEmail = getenv('RESEND_FROM_EMAIL');
        if (!$apiKey || !$fromEmail || !function_exists('curl_init')) {
            return false;
        }

        $payload = [
            'from' => $fromEmail,
            'to' => [$email],
            'subject' => 'Tu código de verificación para La Ruta',
            'text' => 'Tu código de verificación es ' . $code . '. Caduca en 5 minutos.',
            'html' => '<p>Tu código de verificación para La Ruta es:</p><p style="font-size:24px;font-weight:bold;letter-spacing:4px">'
                . htmlspecialchars($code, ENT_QUOTES, 'UTF-8')
                . '</p><p>Este código caduca en 5 minutos.</p>',
        ];

        $handle = curl_init('https://api.resend.com/emails');
        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $apiKey,
                'Content-Type: application/json',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
        ]);

        $response = curl_exec($handle);
        $statusCode = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);

        return $response !== false && $statusCode >= 200 && $statusCode < 300;
    }

    public function verifyCode(string $channel, string $destination, string $code): bool
    {
        $key = $channel . ':' . $destination;
        if (!isset($_SESSION['verification_codes'][$key])) {
            return false;
        }

        $record = &$_SESSION['verification_codes'][$key];
        $expired = (time() - (int) $record['created_at']) > 300;

        if ($expired || $record['attempts'] >= 5) {
            unset($_SESSION['verification_codes'][$key]);
            return false;
        }

        $record['attempts']++;
        if (!password_verify($code, $record['code_hash'])) {
            return false;
        }

        unset($_SESSION['verification_codes'][$key]);
        return true;
    }
}
