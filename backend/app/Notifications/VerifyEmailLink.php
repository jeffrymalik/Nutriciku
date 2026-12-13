<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyEmailLink extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject('Verifikasi email Nutriciku')
            ->greeting('Halo!')
            ->line('Klik tombol di bawah untuk memverifikasi email dan mulai memesan.')
            ->action('Verifikasi email', $url)
            ->line('Abaikan email ini jika Anda tidak mendaftar di Nutriciku.')
            ->salutation('Salam sehat, Nutriciku');
    }
}
