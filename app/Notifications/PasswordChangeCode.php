<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// The 6-digit code emailed to confirm a password change.
class PasswordChangeCode extends Notification
{
    public function __construct(public string $code)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your verification code — Furrhouse Veterinary Clinic')
            ->greeting('Hello ' . $notifiable->first_name . '!')
            ->line('Use this code to confirm the change of your password:')
            ->line('**' . $this->code . '**')
            ->line('The code expires in 10 minutes. If you did not ask for it, ignore this email. Your password stays the same.');
    }
}