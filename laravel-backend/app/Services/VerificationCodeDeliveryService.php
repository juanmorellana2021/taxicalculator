<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

class VerificationCodeDeliveryService
{
    public function send(string $email, string $code): bool
    {
        if (config('services.verification_code_driver') === 'mail') {
            Mail::mailer('altoque_auth')->raw("Tu código de verificación para AlToque es {$code}. Caduca en 5 minutos.", function ($message) use ($email): void {
                $message->from(config('mail.altoque_auth_from'), 'AlToque')
                    ->to($email)->subject('Tu código de verificación para AlToque');
            });

            return true;
        }

        if (config('services.verification_code_driver') === 'resend') {
            return $this->sendEmail($email, $code);
        }

        throw new \LogicException('Unsupported verification code delivery driver.');
    }

    private function sendEmail(string $email, string $code): bool
    {
        $apiKey = config('services.resend.key');
        $from = config('services.resend.from');
        if (!$apiKey || !$from) {
            return false;
        }

        $response = Http::withToken($apiKey)->timeout(15)->post('https://api.resend.com/emails', [
            'from' => $from,
            'to' => [$email],
            'subject' => 'Tu código de verificación para AlToque',
            'text' => "Tu código de verificación es {$code}. Caduca en 5 minutos.",
            'html' => '<p>Tu código de verificación para AlToque es:</p><p style="font-size:24px;font-weight:bold;letter-spacing:4px">'
                . e($code)
                . '</p><p>Este código caduca en 5 minutos.</p>',
        ]);

        return $response->successful();
    }
}