<?php

namespace App\Notifications;

use App\Models\Appointment;
use Carbon\Carbon;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// Sent to the pet owner: the reschedule was approved, declined, or the front desk moved the appointment.
class AppointmentRescheduled extends Notification
{
    // $kind: approved | declined | moved
    public function __construct(public Appointment $appointment, public string $kind, public ?string $note = null, public ?string $oldWhen = null)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function pet(): string
    {
        return $this->appointment->pet->pet_name ?? 'your pet';
    }

    private function when(): string
    {
        return Carbon::parse($this->appointment->appointment_date)->format('M d, Y') . ' · ' . $this->appointment->time_range;
    }

    private function title(): string
    {
        return match ($this->kind) {
            'approved' => 'Reschedule approved for ' . $this->pet(),
            'declined' => 'Reschedule not possible for ' . $this->pet(),
            default => 'Appointment moved for ' . $this->pet(),
        };
    }

    private function body(): string
    {
        return match ($this->kind) {
            'approved' => $this->pet() . "'s appointment is now on " . $this->when() . '.',
            'declined' => 'The front desk could not move the appointment' . ($this->note ? ': ' . $this->note : '.') . ' It stays on ' . $this->when() . '.',
            default => 'The front desk moved ' . $this->pet() . "'s appointment" . ($this->oldWhen ? ' from ' . $this->oldWhen : '')
                . ' to ' . $this->when() . '.' . ($this->note ? ' Note: ' . $this->note : ''),
        };
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title())
            ->greeting('Hello ' . $notifiable->first_name . '!')
            ->line($this->body())
            ->action('View my appointments', route('client.appointments'))
            ->line('Thank you for choosing Furrhouse Veterinary Clinic!');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'appointment_rescheduled',
            'title' => $this->title(),
            'message' => $this->body(),
            'appointment_id' => $this->appointment->id,
            'url' => route('client.appointments', [], false),
        ];
    }
}