<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Billing;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

// The pet owner's "Payments & Receipts": every bill and receipt of their pets.
class BillController extends Controller
{
    // key => [label, bill line types that put a bill in this section]
    public const SECTIONS = [
        'all' => ['All', null],
        'surgery' => ['Surgery', ['procedure']],
        'medicine' => ['Medicines', ['medicine']],
        'checkup' => ['Check-ups & services', ['service']],
        'supply' => ['Supplies', ['supply']],
        'confinement' => ['Confinement', ['confinement']],
    ];

    private function mine()
    {
        return Billing::visibleToOwner()->where('client_id', Auth::id());
    }

    public function index(Request $request)
    {
        $section = array_key_exists((string) $request->input('section'), self::SECTIONS) ? $request->input('section') : 'all';
        $status = in_array($request->input('status'), ['unpaid', 'paid'], true) ? $request->input('status') : null;
        $petId = $request->filled('pet') ? Auth::user()->pets()->whereKey($request->input('pet'))->value('id') : null;

        $filtered = fn (?array $types) => $this->mine()
            ->when($types, fn ($q) => $q->whereHas('billingItems', fn ($i) => $i->whereIn('item_type', $types)))
            ->when($petId, fn ($q) => $q->where('pet_id', $petId))
            ->when($status, fn ($q) => $q->where('payment_status', $status));

        $counts = [];
        foreach (self::SECTIONS as $key => [$label, $types]) {
            $counts[$key] = $filtered($types)->count();
        }

        $bills = $filtered(self::SECTIONS[$section][1])
            ->with(['pet', 'billingItems'])
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $toPay = $this->mine()->where('payment_status', 'unpaid')->with(['pet', 'billingItems'])->orderByDesc('id')->get();
        $paid = $this->mine()->where('payment_status', 'paid')->with('billingItems')->get();

        return view('client.payments', [
            'section' => $section,
            'status' => $status,
            'petId' => $petId,
            'counts' => $counts,
            'bills' => $bills,
            'toPay' => $toPay,
            'amountToPay' => $toPay->sum(fn ($b) => $b->balance_due),
            'paidCount' => $paid->count(),
            'paidTotal' => $paid->sum(fn ($b) => max(0, $b->total_amount)),
            'pets' => Auth::user()->pets()->orderBy('pet_name')->get(['id', 'pet_name']),
            'sections' => self::SECTIONS,
        ]);
    }

    public function show(Billing $bill)
    {
        $this->authorizeBill($bill);

        $bill->load(['pet', 'billingItems', 'appointment.vet', 'receiver']);

        $payment = Payment::where('billing_id', $bill->id)->where('kind', 'bill')->latest('id')->first();

        return view('client.bill', compact('bill', 'payment'));
    }

    // Pay a finalized bill online: GCash reference number (and optionally a screenshot).
    public function pay(Request $request, Billing $bill)
    {
        $this->authorizeBill($bill);

        if ($bill->payment_status !== 'unpaid') {
            return back()->withErrors(['reference_no' => 'This invoice is not waiting for payment.']);
        }

        $payment = Payment::where('billing_id', $bill->id)->where('kind', 'bill')->latest('id')->first();

        if ($payment && $payment->status === 'submitted') {
            return back()->withErrors(['reference_no' => 'You already sent a payment for this invoice. The front desk will verify it shortly.']);
        }

        // Spaces are fine when typing the number; they are removed before checking.
        $request->merge(['reference_no' => preg_replace('/\s+/', '', (string) $request->input('reference_no'))]);

        $data = $request->validate([
            'reference_no' => ['required', 'digits_between:10,20', Rule::unique('payments', 'reference_no')->ignore($payment?->id)],
            'proof' => ['nullable', 'image', 'max:4096'],
        ], [
            'reference_no.required' => 'Please enter your GCash reference number.',
            'reference_no.digits_between' => 'The GCash reference number should be digits only (usually 13 digits).',
            'reference_no.unique' => 'That reference number has already been used.',
        ]);

        $bill->load('billingItems');

        $proofPath = $request->hasFile('proof')
            ? $request->file('proof')->store('payment-proofs', 'public')
            : $payment?->proof_path;

        $attributes = [
            'amount' => $bill->balance_due,
            'method' => 'gcash',
            'status' => 'submitted',
            'reference_no' => $data['reference_no'],
            'proof_path' => $proofPath,
            'submitted_at' => now(),
            'rejection_reason' => null,
        ];

        if ($payment && in_array($payment->status, ['pending', 'rejected'], true)) {
            $payment->update($attributes);
        } else {
            Payment::create($attributes + [
                'kind' => 'bill',
                'billing_id' => $bill->id,
                'appointment_id' => null,
                'client_id' => Auth::id(),
            ]);
        }

        return redirect()->route('client.bills.show', $bill)
            ->with('success', 'Thank you! We received your reference number. The front desk will verify your payment, and your receipt will be sent to you.');
    }

    public function receipt(Billing $bill)
    {
        $this->authorizeReceipt($bill);

        $bill->load(['pet', 'client', 'billingItems', 'receiver', 'appointment.vet']);

        return view('client.receipt', compact('bill'));
    }

    public function receiptPdf(Billing $bill)
    {
        $this->authorizeReceipt($bill);

        $bill->load(['pet', 'client', 'billingItems', 'receiver', 'appointment.vet']);

        return Pdf::loadView('receipts.pdf', ['bill' => $bill])
            ->setPaper('a4')
            ->download('receipt-' . $bill->receipt_no . '.pdf');
    }

    private function authorizeBill(Billing $bill): void
    {
        abort_unless(
            $bill->client_id === Auth::id() && !in_array($bill->payment_status, ['draft', 'void'], true),
            404
        );
    }

    private function authorizeReceipt(Billing $bill): void
    {
        abort_unless($bill->client_id === Auth::id() && $bill->payment_status === 'paid' && $bill->receipt_no, 404);
    }
}