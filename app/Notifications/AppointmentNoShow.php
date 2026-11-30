<?php

namespace App\Notifications;

use App\Models\Appointment;
use Carbon\Carbon;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// Sent to the pet owner when their appointment is marked as a no-show.
class AppointmentNoShow extends Notification
{
    public function __construct(public Appointment $appointment)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function when(): string
    {
        return Carbon::parse($this->appointment->appointment_date)->format('M d, Y');
    }

    private function petName(): string
    {
        return $this->appointment->pet->pet_name ?? 'your pet';
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Missed appointment for ' . $this->petName())
            ->greeting('Hello ' . $notifiable->first_name . '!')
            ->line($this->petName() . "'s appointment on " . $this->when() . ' was marked as a no-show.')
            ->line('Reason: ' . $this->appointment->no_show_reason)
            ->action('Book a new appointment', route('client.book', ['pet' => $this->appointment->pet_id]))
            ->line('We hope to see you soon!');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'appointment_no_show',
            'title' => 'Missed appointment for ' . $this->petName(),
            'message' => $this->petName() . "'s appointment on " . $this->when() . ' was marked as a no-show. Reason: ' . $this->appointment->no_show_reason,
            'appointment_id' => $this->appointment->id,
            'url' => route('client.book', ['pet' => $this->appointment->pet_id], false),
        ];
    }
}