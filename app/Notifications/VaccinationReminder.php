<?php

namespace App\Notifications;

use App\Models\Vaccination;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// The daily reminder job sends this: a declined vaccine to reconsider, or one that is due or overdue.
class VaccinationReminder extends Notification
{
    // $reason: 'declined' | 'due' | 'overdue'
    public function __construct(public Vaccination $vaccination, public string $reason)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function line(): string
    {
        $pet = $this->vaccination->pet->pet_name;
        $vaccine = $this->vaccination->vaccine_name;

        return match ($this->reason) {
            'overdue' => "{$pet}'s {$vaccine} vaccination is overdue (it was due on " . $this->vaccination->due_date->format('M d, Y') . ').',
            'due' => "{$pet}'s {$vaccine} vaccination is due on " . $this->vaccination->due_date->format('M d, Y') . '.',
            default => "{$pet}'s {$vaccine} vaccination is still pending. It was not given at the clinic.",
        };
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Vaccination reminder for ' . $this->vaccination->pet->pet_name)
            ->greeting('Hello ' . $notifiable->first_name . '!')
            ->line($this->line())
            ->line('Keeping vaccines up to date protects your pet from serious illness.')
            ->action('Book the vaccination', route('client.book', ['pet' => $this->vaccination->pet_id]))
            ->line('Thank you for taking care of your pet!');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'vaccination_reminder',
            'title' => 'Vaccination reminder: ' . $this->vaccination->vaccine_name,
            'message' => $this->line() . ' You can book it anytime.',
            'pet_id' => $this->vaccination->pet_id,
            'url' => route('client.book', ['pet' => $this->vaccination->pet_id], false),
        ];
    }
}