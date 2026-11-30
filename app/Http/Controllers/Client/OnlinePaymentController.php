<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Billing;
use App\Models\Payment;
use App\Services\OnlinePayments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

// Pay online with Maya (sandbox), for an appointment booking or for a bill.
class OnlinePaymentController extends Controller
{
    public function __construct(private OnlinePayments $online)
    {
    }

    // ---- Start: an appointment's payment ----
    public function startBooking(Appointment $appointment)
    {
        abort_unless($appointment->client_id === Auth::id() && $this->online->enabled(), 404);

        $payment = $appointment->payment;
        abort_unless($payment, 404);

        if ($payment->status === 'paid') {
            return redirect()->route('client.payment', $appointment)->with('success', 'This payment is already settled.');
        }

        if ($payment->status === 'submitted') {
            return redirect()->route('client.payment', $appointment)->withErrors(['payment' => 'A payment is already waiting for verification.']);
        }

        $appointment->loadMissing('pet');

        return $this->go($payment, 'Appointment for ' . ($appointment->pet->pet_name ?? 'your pet') . ': ' . $appointment->service_type);
    }

    // ---- Start: a bill ----
    public function startBill(Billing $bill)
    {
        abort_unless(
            $bill->client_id === Auth::id() && !in_array($bill->payment_status, ['draft', 'void'], true) && $this->online->enabled(),
            404
        );

        if ($bill->payment_status === 'paid') {
            return redirect()->route('client.bills.show', $bill)->with('success', 'This bill is already paid.');
        }

        $existing = Payment::where('billing_id', $bill->id)->where('kind', 'bill')->latest('id')->first();

        if ($existing && $existing->status === 'submitted') {
            return redirect()->route('client.bills.show', $bill)->withErrors(['payment' => 'A payment is already waiting for verification.']);
        }

        $bill->load(['billingItems', 'pet']);

        $payment = ($existing && in_array($existing->status, ['pending', 'rejected'], true)) ? $existing : new Payment();
        $payment->forceFill([
            'kind' => 'bill',
            'billing_id' => $bill->id,
            'appointment_id' => null,
            'client_id' => Auth::id(),
            'amount' => $bill->balance_due,
            'method' => 'maya',
            'status' => 'pending',
        ])->save();

        return $this->go($payment, 'Bill ' . $bill->bill_no . ' for ' . ($bill->pet->pet_name ?? 'your pet'));
    }

    private function go(Payment $payment, string $itemName)
    {
        $urls = [
            'success' => route('client.online.return', ['payment' => $payment, 'result' => 'success']),
            'failure' => route('client.online.return', ['payment' => $payment, 'result' => 'failure']),
            'cancel' => route('client.online.return', ['payment' => $payment, 'result' => 'cancel']),
        ];

            [$provider, $url] = $this->online->begin($payment, $itemName, $urls, Auth::user(), request()->boolean('practice'));

        return redirect()->away($url);
    }

    // ---- The pet owner comes back from Maya: we ask Maya what really happened ----
    public function return(Request $request, Payment $payment)
    {
        abort_unless($payment->client_id === Auth::id(), 403);

        $back = $this->backUrl($payment);

        if ($payment->status === 'paid') {
            return redirect($back)->with('success', 'This payment is already confirmed.');
        }

        if ($request->input('result') === 'cancel') {
            return redirect($back)->withErrors(['payment' => 'The payment was cancelled. You can try again whenever you are ready.']);
        }

        $state = $this->online->verify($payment);

        if ($state === 'paid') {
            try {
                $this->online->complete($payment);
            } catch (ValidationException $e) {
                return redirect($back)->withErrors($e->errors());
            }

            return redirect($back)->with('success', $payment->kind === 'bill'
                ? 'Payment received (sandbox). Your bill is paid and your receipt was issued and sent to you.'
                : 'Payment received (sandbox). Your appointment is now booked.');
        }

        if ($state === 'failed') {
            $this->online->fail($payment, 'The Maya sandbox payment was declined or not completed.');

            return redirect($back)->withErrors(['payment' => 'The payment was not completed (declined or cancelled). You can try again.']);
        }

        // Maya has not reported the result yet: show a waiting page that checks again by itself.
        return view('client.online_status', [
            'payment' => $payment,
            'attempt' => (int) $request->input('attempt', 1),
            'checkUrl' => route('client.online.return', ['payment' => $payment, 'attempt' => (int) $request->input('attempt', 1) + 1]),
            'backUrl' => $back,
        ]);
    }

    // ---- The built-in practice checkout (when Maya's test site cannot be reached, or mode = simulated) ----
    public function simulated(Payment $payment)
    {
        abort_unless($payment->client_id === Auth::id() && $payment->provider === 'simulated' && $this->online->enabled(), 404);

        if ($payment->status === 'paid') {
            return redirect($this->backUrl($payment))->with('success', 'This payment is already confirmed.');
        }

        return view('client.online_simulated', [
            'payment' => $payment,
            'amount' => $payment->amount,
            'description' => $this->describe($payment),
            'confirmUrl' => route('client.online.simulated.confirm', $payment),
            'backUrl' => $this->backUrl($payment),
        ]);
    }

    public function simulatedConfirm(Request $request, Payment $payment)
    {
        abort_unless($payment->client_id === Auth::id() && $payment->provider === 'simulated' && $this->online->enabled(), 404);

        $back = $this->backUrl($payment);
        $outcome = in_array($request->input('outcome'), ['success', 'failed', 'cancel'], true) ? $request->input('outcome') : 'cancel';

        if ($outcome === 'cancel') {
            return redirect($back)->withErrors(['payment' => 'The payment was cancelled. You can try again whenever you are ready.']);
        }

        if ($outcome === 'failed') {
            $this->online->fail($payment, 'The practice payment was declined (test).');

            return redirect($back)->withErrors(['payment' => 'The payment was declined (test). You can try again.']);
        }

        try {
            $this->online->complete($payment);
        } catch (ValidationException $e) {
            return redirect($back)->withErrors($e->errors());
        }

        return redirect($back)->with('success', $payment->kind === 'bill'
            ? 'Payment received (sandbox). Your bill is paid and your receipt was issued and sent to you.'
            : 'Payment received (sandbox). Your appointment is now booked.');
    }

    private function backUrl(Payment $payment): string
    {
        return $payment->kind === 'bill'
            ? route('client.bills.show', $payment->billing_id)
            : route('client.payment', $payment->appointment_id);
    }

    private function describe(Payment $payment): string
    {
        if ($payment->kind === 'bill') {
            $bill = Billing::with('pet')->find($payment->billing_id);

            return 'Bill ' . ($bill->bill_no ?? '') . ' for ' . ($bill->pet->pet_name ?? 'your pet');
        }

        $appointment = Appointment::with('pet')->find($payment->appointment_id);

        return 'Appointment for ' . ($appointment->pet->pet_name ?? 'your pet') . ': ' . ($appointment->service_type ?? '');
    }
}