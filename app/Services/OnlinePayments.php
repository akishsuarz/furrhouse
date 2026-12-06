<?php

namespace App\Services;

use App\Models\Billing;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\PaymentVerified;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

// Online payments in sandbox: Maya's test checkout, or the built-in practice checkout.
class OnlinePayments
{
    public function __construct(private MayaCheckout $maya, private BillService $bills)
    {
    }

    public function mode(): string
    {
        return (string) config('clinic.payment_mode', 'maya_sandbox');
    }

    // False in "manual" mode: the old reference number + front desk verification flow.
    public function enabled(): bool
    {
        return in_array($this->mode(), ['maya_sandbox', 'simulated'], true);
    }

    /**
     * Starts a payment attempt and returns [provider, url]: where to send the pet owner.
     * Maya's hosted page when it works, otherwise the built-in practice checkout.
     */
    public function begin(Payment $payment, string $itemName, array $urls, ?User $buyer, bool $practice = false): array
    {
        $ref = 'FH-' . ($payment->kind === 'bill' ? 'B' : 'A') . str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT) . '-' . strtoupper(Str::random(4));

        $payment->forceFill([
            'method' => 'maya',
            'status' => 'pending',
            'request_ref' => $ref,
            'rejection_reason' => null,
        ])->save();

        if (!$practice && $this->mode() === 'maya_sandbox' && $this->maya->isConfigured()) {
            try {
                $checkout = $this->maya->create($ref, (float) $payment->amount, $itemName, $buyer, $urls);

                $payment->forceFill(['provider' => 'maya', 'provider_ref' => $checkout['checkoutId']])->save();

                return ['maya', $checkout['redirectUrl']];
            } catch (\Throwable $e) {
                Log::warning('Maya checkout could not be created, using the practice checkout: ' . $e->getMessage());
            }
        }

        $payment->forceFill(['provider' => 'simulated', 'provider_ref' => null])->save();

        return ['simulated', route('client.online.simulated', $payment)];
    }

    // What happened to the payment: 'paid', 'failed' or 'pending'. Never trusts the browser.
    public function verify(Payment $payment): string
    {
        if ($payment->status === 'paid') {
            return 'paid';
        }

        if ($payment->provider === 'maya' && $payment->request_ref) {
            try {
                return $this->maya->status($payment->request_ref, $payment->provider_ref, (float) $payment->amount);
            } catch (\Throwable $e) {
                Log::warning('Maya status check failed: ' . $e->getMessage());
            }
        }

        return 'pending';
    }

    // The payment is confirmed: confirm the appointment, or pay the bill and issue the receipt.
    public function complete(Payment $payment): void
    {
        $payment->refresh();

        if ($payment->status === 'paid') {
            return;
        }

        // ---- A bill: paid, and the digital receipt is issued and sent ----
        if ($payment->kind === 'bill') {
            $bill = Billing::findOrFail($payment->billing_id);

            if ($bill->payment_status === 'paid') {
                $payment->update(['status' => 'cancelled', 'rejection_reason' => 'The invoice was already paid another way.']);

                throw ValidationException::withMessages(['payment' => 'This invoice was already paid, so this payment was cancelled.']);
            }

            $this->bills->recordPayment($bill, 'maya', $payment->request_ref, null, $payment);

            return;
        }

        // ---- Paid when booking: the appointment is now booked ----
        DB::transaction(function () use ($payment) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'paid') {
                return;
            }

            $locked->update([
                'status' => 'paid',
                'method' => 'maya',
                'reference_no' => $locked->request_ref,
                'submitted_at' => $locked->submitted_at ?? now(),
                'verified_at' => now(),
                'paid_at' => now(),
                'rejection_reason' => null,
            ]);

            $appointment = $locked->appointment;
            if ($appointment && $appointment->status === 'pending') {
                $appointment->update(['status' => 'confirmed']);
            }
        });

        $payment->refresh()->load(['appointment.pet', 'client']);

        try {
            $payment->client?->notify(new PaymentVerified($payment));
        } catch (\Throwable $e) {
            Log::warning('Payment notification failed: ' . $e->getMessage());
        }
    }

    public function fail(Payment $payment, string $reason): void
    {
        if ($payment->status !== 'paid') {
            $payment->update(['status' => 'rejected', 'rejection_reason' => $reason]);
        }
    }
}