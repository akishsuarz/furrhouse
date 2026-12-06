<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// Sent to the pet owner when the front desk could not verify their GCash payment
// (for an appointment booking, or for a bill).
class PaymentRejected extends Notification
{
    public function __construct(public Payment $payment)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function isBill(): bool
    {
        return $this->payment->kind === 'bill' && $this->payment->billing_id;
    }

    private function petName(): string
    {
        return $this->payment->appointment?->pet?->pet_name
            ?? $this->payment->bill?->pet?->pet_name
            ?? 'your pet';
    }

    private function target(bool $absolute = true): string
    {
        return $this->isBill()
            ? route('client.bills.show', $this->payment->billing_id, $absolute)
            : route('client.payment', $this->payment->appointment_id, $absolute);
    }

    private function subject(): string
    {
        return $this->isBill()
            ? $this->petName() . "'s invoice"
            : $this->petName() . "'s appointment";
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("We couldn't verify your GCash payment")
            ->greeting('Hello ' . $notifiable->first_name . '!')
            ->line("We couldn't verify the GCash payment for " . $this->subject() . '.')
            ->line('Reason: ' . $this->payment->rejection_reason)
            ->line('Please check the details and submit your reference number again.')
            ->action('Submit payment again', $this->target())
            ->line('If you need help, please contact the clinic front desk.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'payment_rejected',
            'title' => "We couldn't verify your payment",
            'message' => 'Reason: ' . $this->payment->rejection_reason . ' Please submit your GCash reference number again for ' . $this->subject() . '.',
            'appointment_id' => $this->payment->appointment_id,
            'bill_id' => $this->payment->billing_id,
            'url' => $this->target(false),
        ];
    }
}