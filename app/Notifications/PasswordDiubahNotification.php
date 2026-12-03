<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordDiubahNotification extends Notification
{
    public function __construct(protected string $ip, protected string $waktu) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Kata sandi akun PELITA Anda diubah')
            ->greeting('Halo, ' . $notifiable->name)
            ->line("Kata sandi akun PELITA Anda baru saja diubah pada {$this->waktu} (alamat IP {$this->ip}).")
            ->line('Jika ini bukan Anda, segera hubungi Admin Kepegawaian atau Superadmin untuk mereset kata sandi.');
    }
}