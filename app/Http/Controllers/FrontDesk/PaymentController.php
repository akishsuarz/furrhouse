<?php

namespace App\Http\Controllers\FrontDesk;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Notifications\PaymentRejected;
use App\Notifications\PaymentVerified;
use App\Services\BillService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

// Payments waiting to be collected or checked: cash at the front desk, Maya (confirmed automatically) and GCash
// (the front desk checks the reference number against the clinic's GCash account).
// Two kinds: paying when booking, and paying an invoice online.
class PaymentController extends Controller
{
    public function __construct(private BillService $bills)
    {
    }

    public function index(Request $request)
    {
        // Opens on "Awaiting payment" when something is waiting there (a booking made at the desk), else on the GCash checks.
        $default = Payment::where('method', 'cash')->where('status', 'pending')->exists() ? 'pending' : 'submitted';
        $tab = in_array($request->input('tab'), ['submitted', 'pending', 'paid', 'rejected'], true)
            ? $request->input('tab')
            : $default;

        $counts = Payment::whereIn('method', ['gcash', 'maya', 'cash'])
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $payments = Payment::with(['appointment.pet', 'appointment.services', 'bill.pet', 'bill.billingItems', 'client', 'verifier'])
            ->whereIn('method', ['gcash', 'maya', 'cash'])
            ->where('status', $tab)
            // The verification queue is oldest first; the other tabs show the latest first.
            ->when($tab === 'submitted', fn ($q) => $q->orderBy('submitted_at'), fn ($q) => $q->orderByDesc('updated_at'))
            ->paginate(15)
            ->withQueryString();

        return view('frontdesk.payments', compact('tab', 'counts', 'payments'));
    }

    // The reference number matches the clinic's GCash record.
    public function verify(Request $request, Payment $payment)
    {
        // Maya payments are confirmed by Maya itself; only GCash references are verified by hand.
        if ($payment->method === 'maya') {
            throw ValidationException::withMessages(['reference_no' => 'This is a Maya payment. Maya confirms it automatically, so there is nothing to verify.']);
        }

        $request->merge(['reference_no' => preg_replace('/\s+/', '', (string) $request->input('reference_no'))]);

        $data = $request->validate([
            'reference_no' => ['required', 'digits_between:10,20', Rule::unique('payments', 'reference_no')->ignore($payment->id)],
        ], [
            'reference_no.required' => 'Enter the GCash reference number you checked.',
            'reference_no.digits_between' => 'The GCash reference number should be digits only (usually 13 digits).',
            'reference_no.unique' => 'That reference number is already used by another payment.',
        ]);

        // ---- Payment of a bill: the bill is paid and the digital receipt is issued ----
        if ($payment->kind === 'bill') {
            $bill = $payment->bill;
            abort_unless($bill, 404);

            $this->bills->recordPayment($bill, 'gcash', $data['reference_no'], Auth::id(), $payment);

            return back()->with('success', 'Payment verified. The invoice is paid, and the digital receipt was issued and sent to the pet owner.');
        }

        // ---- Payment made when booking an appointment: the appointment is now booked ----
        DB::transaction(function () use ($payment, $data) {
            // Locked so two staff members can't verify the same payment at once.
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if (!in_array($locked->status, ['submitted', 'pending'], true)) {
                throw ValidationException::withMessages(['reference_no' => 'This payment has already been handled.']);
            }

            $locked->update([
                'status' => 'paid',
                'reference_no' => $data['reference_no'],
                'verified_by' => Auth::id(),
                'verified_at' => now(),
                'paid_at' => now(),
                'rejection_reason' => null,
            ]);

            // Paid = the appointment is now booked.
            $appointment = $locked->appointment;
            if ($appointment && $appointment->status === 'pending') {
                $appointment->update(['status' => 'confirmed']);
            }
        });

        $payment->refresh()->load(['appointment.pet', 'client']);
        $this->notifyClient($payment, new PaymentVerified($payment));

        return back()->with('success', 'Payment verified. The appointment is now booked and the pet owner was notified.');
    }

    // The pet owner paid cash at the front desk for a booking.
    public function cash(Payment $payment)
    {
        abort_unless($payment->kind === 'booking' && $payment->method === 'cash', 404);

        DB::transaction(function () use ($payment) {
            // Locked so two staff members can't record the same payment at once.
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['reference_no' => 'This payment has already been handled.']);
            }

            $locked->update([
                'status' => 'paid',
                'verified_by' => Auth::id(),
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
        $this->notifyClient($payment, new PaymentVerified($payment));

        return redirect()->route('frontdesk.payments', ['tab' => 'pending'])
            ->with('success', 'Cash payment recorded for ' . ($payment->appointment->pet->pet_name ?? 'the appointment') . '. ₱' . number_format($payment->amount, 2) . ' received. You can open its receipt under the Paid tab.');
    }

    // Receipt for a payment made online when booking (a paid bill has its own receipt).
    public function receipt(Payment $payment)
    {
        abort_unless($payment->status === 'paid', 404);

        if ($payment->kind === 'bill') {
            $bill = $payment->bill;
            abort_unless($bill && $bill->receipt_no, 404);

            return redirect()->route('frontdesk.receipts.show', $bill);
        }

        $payment->load(['appointment.pet', 'appointment.services', 'appointment.vet', 'client', 'verifier']);

        return view('frontdesk.payment_receipt', compact('payment'));
    }

    // The payment could not be verified: tell the owner why so they can submit again.
    public function reject(Request $request, Payment $payment)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ], [
            'reason.required' => 'Please enter a reason, so the pet owner knows what to fix.',
        ]);

        DB::transaction(function () use ($payment, $data) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'submitted') {
                throw ValidationException::withMessages(['reason' => 'Only a submitted payment can be rejected.']);
            }

            $locked->update([
                'status' => 'rejected',
                'rejection_reason' => $data['reason'],
                'verified_by' => Auth::id(),
                'verified_at' => now(),
            ]);
        });

        $payment->refresh()->load(['appointment.pet', 'bill.pet', 'client']);
        $this->notifyClient($payment, new PaymentRejected($payment));

        return back()->with('success', 'Payment rejected. The pet owner was notified and can submit again.');
    }

    // A failed email must never undo a verification, so errors are only logged.
    private function notifyClient(Payment $payment, $notification): void
    {
        if (!$payment->client) {
            return;
        }

        try {
            $payment->client->notify($notification);
        } catch (\Throwable $e) {
            Log::warning('Payment notification failed: ' . $e->getMessage());
        }
    }
}