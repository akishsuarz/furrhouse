<?php

namespace App\Notifications;

use App\Models\Billing;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

// Sent to the pet owner when a bill is paid (online or in cash): the digital receipt.
class ReceiptIssued extends Notification
{
    public function __construct(public Billing $bill)
    {
        $this->bill->loadMissing(['pet', 'client', 'billingItems', 'receiver', 'appointment.vet']);
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function amountPaid(): string
    {
        return '₱' . number_format(max(0, $this->bill->total_amount - $this->bill->prepaid_amount), 2);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $bill = $this->bill;

        $mail = (new MailMessage)
            ->subject('Your receipt ' . $bill->receipt_no . ' — Furrhouse Veterinary Clinic')
            ->greeting('Hello ' . $notifiable->first_name . '!')
            ->line('Thank you! We received your payment for ' . ($bill->pet->pet_name ?? 'your pet') . "'s invoice.")
            ->line('Receipt number: ' . $bill->receipt_no)
            ->line('Total: ₱' . number_format($bill->total_amount, 2) . ' · Paid: ' . $this->amountPaid() . ' (' . ($bill->payment_method_label ?: '—') . ')')
            ->action('View your receipt', route('client.receipts.show', $bill))
            ->line('Your PDF receipt is attached. You can always find it under Payments & Receipts.');

        try {
            $pdf = Pdf::loadView('receipts.pdf', ['bill' => $bill])->setPaper('a4')->output();
            $mail->attachData($pdf, 'receipt-' . $bill->receipt_no . '.pdf', ['mime' => 'application/pdf']);
        } catch (\Throwable $e) {
            Log::warning('Receipt PDF could not be attached: ' . $e->getMessage());
        }

        return $mail;
    }

    public function toArray(object $notifiable): array
    {
        $bill = $this->bill;

        return [
            'type' => 'receipt_issued',
            'title' => 'Receipt ' . $bill->receipt_no,
            'message' => 'We received your payment of ' . $this->amountPaid() . ' for ' . ($bill->pet->pet_name ?? 'your pet')
                . "'s invoice (" . ($bill->payment_method_label ?: 'payment') . '). Your digital receipt is ready.',
            'bill_id' => $bill->id,
            'url' => route('client.receipts.show', $bill, false),
        ];
    }
}