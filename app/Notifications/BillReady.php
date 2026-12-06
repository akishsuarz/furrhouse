<?php

namespace App\Notifications;

use App\Models\Billing;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// Sent to the pet owner when the front desk finalizes their bill.
class BillReady extends Notification
{
    public function __construct(public Billing $bill)
    {
        $this->bill->loadMissing(['pet', 'billingItems']);
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function petName(): string
    {
        return $this->bill->pet->pet_name ?? 'your pet';
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Your invoice for {$this->petName()} is ready")
            ->greeting('Hello ' . $notifiable->first_name . '!')
            ->line("{$this->petName()}'s invoice is ready: ₱" . number_format($this->bill->balance_due, 2) . ' to pay.')
            ->line('You can pay online with Maya or GCash, or at the clinic front desk.')
            ->action('View the invoice', route('client.bills.show', $this->bill))
            ->line('Thank you for choosing Furrhouse Veterinary Clinic!');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'bill_ready',
            'title' => "Your invoice for {$this->petName()} is ready",
            'message' => '₱' . number_format($this->bill->balance_due, 2) . ' to pay. You can pay online with Maya or GCash, or at the front desk.',
            'bill_id' => $this->bill->id,
            'url' => route('client.bills.show', $this->bill, false),
        ];
    }
}