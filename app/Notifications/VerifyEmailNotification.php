<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyEmailNotification extends VerifyEmail
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail($notifiable)
    {
        $verificationUrl = $this->verificationUrl($notifiable);

        return (new MailMessage)
            ->subject('Verifique seu endereço de email')
            ->greeting('Olá ' . $notifiable->name . '!')
            ->line('Obrigado por se registrar em nossa plataforma.')
            ->line('Para começar a usar sua conta, você precisa verificar seu endereço de email clicando no botão abaixo:')
            ->action('Verificar Email', $verificationUrl)
            ->line('Se você não criou uma conta, nenhuma ação é necessária.')
            ->line('Este link de verificação expirará em 60 minutos.');
    }
} 