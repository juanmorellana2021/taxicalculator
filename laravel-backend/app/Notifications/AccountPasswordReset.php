<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class AccountPasswordReset extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->mailer('altoque_auth')
            ->from(config('mail.altoque_auth_from'), 'AlToque')
            ->subject('Crea o recupera tu contraseña de AlToque')
            ->line('Recibimos una solicitud para crear o cambiar tu contraseña.')
            ->action('Crear contraseña', $this->resetUrl($notifiable))
            ->line('El enlace caduca en 60 minutos. Si no solicitaste este cambio, ignora este correo.');
    }
}
