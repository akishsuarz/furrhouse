<?php

namespace App\Notifications;

use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// Sent to the pet owner when their online payment is confirmed (Maya, or GCash verified by the front desk).
class PaymentVerified extends Notification
{
    public function __construct(public Payment $payment)
    {
    }

    // In-app notification first, then the email.
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function appointmentWhen(): string
    {
        $a = $this->payment->appointment;

        return Carbon::parse($a->appointment_date)->format('M d, Y')
            . ' at ' . Carbon::parse($a->appointment_time)->format('g:i A');
    }

    public function toMail(object $notifiable): MailMessage
    {
        $a = $this->payment->appointment;

        return (new MailMessage)
            ->subject('Payment received — your appointment is booked')
            ->greeting('Hello ' . $notifiable->first_name . '!')
            ->line('Your ' . $this->payment->method_name . ' payment of ₱' . number_format($this->payment->amount, 2) . ' was confirmed. The transaction was successful and your appointment is now booked.')
            ->line('Pet: ' . $a->pet->pet_name)
            ->line('When: ' . $this->appointmentWhen())
            ->line('Services: ' . $a->service_type)
            ->line($this->payment->method_name . ' reference: ' . $this->payment->reference_no)
            ->action('View my appointment', route('client.payment', $a))
            ->line('Thank you for choosing Furrhouse Veterinary Clinic!');
    }

    // What the Notifications page shows.
    public function toArray(object $notifiable): array
    {
        $a = $this->payment->appointment;

        return [
            'type' => 'payment_verified',
            'title' => 'Payment received — appointment booked',
            'message' => 'Your ' . $this->payment->method_name . ' payment of ₱' . number_format($this->payment->amount, 2)
                . ' was confirmed. The transaction was successful, and ' . $a->pet->pet_name
                . "'s appointment on " . $this->appointmentWhen() . ' is now booked.',
            'appointment_id' => $a->id,
            'url' => route('client.payment', $a, false),
        ];
    }
}