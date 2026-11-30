<?php

namespace App\Notifications;

use App\Models\Vaccination;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// Sent to the pet owner right away when they decline a vaccination at the clinic.
class VaccinationDeclined extends Notification
{
    public function __construct(public Vaccination $vaccination)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function petName(): string
    {
        return $this->vaccination->pet->pet_name;
    }

    private function remindDate(): string
    {
        return $this->vaccination->remind_on ? $this->vaccination->remind_on->format('M d, Y') : 'soon';
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Vaccination reminder for ' . $this->petName())
            ->greeting('Hello ' . $notifiable->first_name . '!')
            ->line($this->petName() . "'s " . $this->vaccination->vaccine_name . ' vaccination is still due. It was not given at the clinic today.')
            ->line('Vaccines protect your pet from serious illness. We will remind you again on ' . $this->remindDate() . '.')
            ->action('Book the vaccination', route('client.book', ['pet' => $this->vaccination->pet_id]))
            ->line('If you have questions, please ask our front desk or veterinarian.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'vaccination_declined',
            'title' => 'Vaccination reminder: ' . $this->vaccination->vaccine_name,
            'message' => $this->petName() . "'s " . $this->vaccination->vaccine_name
                . ' is still due. We will remind you again on ' . $this->remindDate() . '. You can book it anytime.',
            'pet_id' => $this->vaccination->pet_id,
            'url' => route('client.book', ['pet' => $this->vaccination->pet_id], false),
        ];
    }
}