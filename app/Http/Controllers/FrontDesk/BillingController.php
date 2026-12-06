<?php

namespace App\Http\Controllers\FrontDesk;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Billing;
use App\Models\BillingItem;
use App\Models\Inventory;
use App\Models\Payment;
use App\Models\Pet;
use App\Services\BillService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

// Front desk: arrange, fix and finalize bills, and take payment.
class BillingController extends Controller
{
    public function __construct(private BillService $bills)
    {
    }

    // ------------------------------------------------------------------
    // The Billing tab: bills by stage, and a place to start a new bill
    // ------------------------------------------------------------------
    public function index(Request $request)
    {
        $tab = in_array($request->input('tab'), ['draft', 'unpaid', 'paid'], true) ? $request->input('tab') : 'draft';

        $counts = Billing::whereIn('payment_status', ['draft', 'unpaid', 'paid'])
            ->selectRaw('payment_status, count(*) as total')
            ->groupBy('payment_status')
            ->pluck('total', 'payment_status');

        $bills = Billing::with(['pet.owner', 'client', 'billingItems'])
            ->where('payment_status', $tab)
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        // ---- Start a bill ----
        $search = trim((string) $request->input('search', ''));
        $pet = null;
        $matches = collect();
        $petAppointments = collect();

        if ($request->filled('pet')) {
            $pet = Pet::with('owner')->find($request->input('pet'));
        } elseif ($search !== '') {
            // An RFID scan matches exactly and opens that pet directly; typed text lists matches.
            $pet = Pet::with('owner')->where('rfid_serial', $search)->first();

            if (!$pet) {
                $matches = Pet::with('owner')->searchPetOrOwner($search)->orderBy('pet_name')->limit(30)->get();
            }
        }

        if ($pet) {
            $petAppointments = Appointment::where('pet_id', $pet->id)
                ->where('status', '!=', 'cancelled')
                ->whereDoesntHave('bill', fn ($q) => $q->where('payment_status', '!=', 'void'))
                ->orderByDesc('appointment_date')
                ->limit(8)
                ->get();
        }

        // Appointments of the last 7 days that have no bill yet.
        $ready = Appointment::with(['pet.owner', 'client'])
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->whereDate('appointment_date', '>=', today()->subDays(7))
            ->whereDate('appointment_date', '<=', today())
            ->whereDoesntHave('bill', fn ($q) => $q->where('payment_status', '!=', 'void'))
            ->orderByDesc('appointment_date')
            ->orderBy('appointment_time')
            ->limit(15)
            ->get();

        $paidToday = Billing::with('billingItems')
            ->where('payment_status', 'paid')
            ->whereDate('payment_date', today())
            ->get()
            ->sum(fn ($b) => $b->total_amount);

        $awaiting = Billing::with('billingItems')
            ->where('payment_status', 'unpaid')
            ->get()
            ->sum(fn ($b) => $b->balance_due);

        return view('frontdesk.billing', compact(
            'tab', 'counts', 'bills', 'search', 'pet', 'matches', 'petAppointments', 'ready', 'paidToday', 'awaiting'
        ));
    }

    // Creates a draft bill for an appointment (or for a walk-in pet) and opens the builder.
    public function start(Request $request)
    {
        $data = $request->validate([
            'appointment_id' => ['nullable', 'integer', 'exists:appointments,id'],
            'pet_id' => ['nullable', 'integer', 'exists:pets,id'],
        ]);

        if (!empty($data['appointment_id'])) {
            $bill = $this->bills->draftForAppointment(Appointment::findOrFail($data['appointment_id']));
        } elseif (!empty($data['pet_id'])) {
            $bill = $this->bills->draftForPet(Pet::findOrFail($data['pet_id']));
        } else {
            return back()->withErrors(['pet_id' => 'Choose an appointment or a pet first.']);
        }

        return redirect()->route('frontdesk.bill.show', $bill)
            ->with('success', 'The invoice is ready. Check the items, fix anything that needs changing, then finalize it.');
    }

    // ------------------------------------------------------------------
    // One bill: the builder (draft) or the finished bill
    // ------------------------------------------------------------------
    public function show(Billing $bill)
    {
        $bill->load([
            'pet.owner', 'client', 'appointment.services', 'appointment.vet',
            'billingItems.inventory', 'finalizer', 'receiver', 'payments',
        ]);

        return view('frontdesk.bill', [
            'bill' => $bill,
            'inventory' => Inventory::orderBy('item_name')->get(['id', 'item_name', 'category', 'unit', 'quantity', 'unit_price']),
            'confinementRate' => (float) config('clinic.confinement_rate', 0),
            'onlinePayment' => $bill->payments->first(fn ($p) => $p->kind === 'bill' && in_array($p->status, ['pending', 'submitted'], true)),
        ]);
    }

    public function addItem(Request $request, Billing $bill)
    {
        $data = $request->validate([
            'mode' => ['required', 'in:inventory,manual'],
            'inventory_id' => ['required_if:mode,inventory', 'nullable', 'integer', 'exists:inventory,id'],
            'item_type' => ['required_if:mode,manual', 'nullable', 'in:' . implode(',', array_keys(BillingItem::TYPES))],
            'description' => ['required_if:mode,manual', 'nullable', 'string', 'max:200'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'unit_price' => ['required_if:mode,manual', 'nullable', 'numeric', 'min:0', 'max:1000000'],
        ], [
            'description.required_if' => 'Please describe the charge.',
            'unit_price.required_if' => 'Please enter the price.',
            'inventory_id.required_if' => 'Please choose an item from the inventory.',
        ]);

        if ($data['mode'] === 'inventory') {
            $item = Inventory::findOrFail($data['inventory_id']);

            if ($data['quantity'] > $item->quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Only {$item->quantity} {$item->unit} of {$item->item_name} left in stock.",
                ]);
            }

            $category = mb_strtolower((string) $item->category);
            $isMedicine = str_contains($category, 'medic') || str_contains($category, 'vaccine');

            $this->bills->addLine($bill, [
                'item_type' => $isMedicine ? 'medicine' : 'supply',
                'description' => $item->item_name,
                'quantity' => $data['quantity'],
                'unit_price' => $data['unit_price'] ?? $item->unit_price,
                'inventory_id' => $item->id,
                'deduct_on_finalize' => true,       // taken from stock when the bill is finalized
            ]);
        } else {
            $this->bills->addLine($bill, [
                'item_type' => $data['item_type'],
                'description' => $data['description'],
                'quantity' => $data['quantity'],
                'unit_price' => $data['unit_price'],
            ]);
        }

        return back()->with('success', 'Item added to the invoice.');
    }

    public function updateItem(Request $request, Billing $bill, BillingItem $item)
    {
        abort_unless($item->billing_id === $bill->id, 404);

        $data = $request->validate([
            'description' => ['required', 'string', 'max:200'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:1000000'],
        ]);

        $this->bills->updateLine($item, $data);

        return back()->with('success', 'Line updated.');
    }

    public function removeItem(Billing $bill, BillingItem $item)
    {
        abort_unless($item->billing_id === $bill->id, 404);

        $this->bills->removeLine($item);

        return back()->with('success', 'Line removed from the invoice.');
    }

    // Confinement: admitted and discharged dates, charged per day.
    public function confinement(Request $request, Billing $bill)
    {
        if ($request->boolean('clear')) {
            $this->bills->setConfinement($bill, null, null);

            return back()->with('success', 'Confinement removed from the invoice.');
        }

        $data = $request->validate([
            'admitted_on' => ['required', 'date'],
            'discharged_on' => ['required', 'date', 'after_or_equal:admitted_on'],
            'rate' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
        ], [
            'discharged_on.after_or_equal' => 'The discharge date cannot be before the admission date.',
        ]);

        $this->bills->setConfinement($bill, $data['admitted_on'], $data['discharged_on'], isset($data['rate']) ? (float) $data['rate'] : null);

        return back()->with('success', 'Confinement added to the invoice.');
    }

    public function details(Request $request, Billing $bill)
    {
        $data = $request->validate([
            'discount' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $bill->load('billingItems');
        $discount = (float) ($data['discount'] ?? 0);

        if ($discount > $bill->subtotal) {
            throw ValidationException::withMessages(['discount' => 'The discount cannot be more than the invoice subtotal.']);
        }

        $this->bills->setDiscountAndNotes($bill, $discount, $data['notes'] ?? null);

        return back()->with('success', 'Discount and notes saved.');
    }

    // Pull in anything new from the visit (services, supplies a vet took, online prepayments).
    public function refresh(Billing $bill)
    {
        $this->bills->pullFromVisit($bill);

        return back()->with('success', 'The invoice was updated with the latest from the visit.');
    }

    public function finalize(Billing $bill)
    {
        $finalized = $this->bills->finalize($bill, Auth::id());

        $message = $finalized->payment_status === 'paid'
            ? 'Invoice finalized. It was already fully paid online, so the receipt has been issued.'
            : 'Invoice finalized. The pet owner can now see it and pay online, or you can take payment here.';

        return redirect()->route('frontdesk.bill.show', $finalized)->with('success', $message);
    }

    public function reopen(Billing $bill)
    {
        $this->bills->reopen($bill);

        return back()->with('success', 'The invoice is open for editing again. Finalize it when it is correct.');
    }

    public function destroy(Billing $bill)
    {
        $this->bills->deleteDraft($bill);

        return redirect()->route('frontdesk.billing')->with('success', 'The draft invoice was deleted.');
    }

    // Take payment at the front desk: cash, or a GCash reference.
    public function pay(Request $request, Billing $bill)
    {
        $request->merge(['reference_no' => preg_replace('/\s+/', '', (string) $request->input('reference_no'))]);

        $data = $request->validate([
            'method' => ['required', 'in:cash,gcash'],
            'reference_no' => [
                'nullable', 'required_if:method,gcash', 'digits_between:10,20',
                Rule::unique('billing', 'reference_no')->ignore($bill->id),
                Rule::unique('payments', 'reference_no'),
            ],
            'cash_received' => ['nullable', 'numeric', 'min:0'],
        ], [
            'reference_no.required_if' => 'Enter the GCash reference number.',
            'reference_no.digits_between' => 'The GCash reference number should be digits only (usually 13 digits).',
            'reference_no.unique' => 'That reference number has already been used.',
        ]);

        $bill->load('billingItems');

        if ($data['method'] === 'cash' && isset($data['cash_received']) && $data['cash_received'] !== null
            && (float) $data['cash_received'] < $bill->balance_due) {
            throw ValidationException::withMessages(['cash_received' => 'The cash received is less than the balance due.']);
        }

        // If the pet owner already sent a GCash payment for this bill, use that payment row.
        $online = Payment::where('billing_id', $bill->id)->where('kind', 'bill')
            ->whereIn('status', ['pending', 'submitted'])->latest()->first();

        if ($data['method'] === 'cash' && $online && $online->status === 'submitted') {
            throw ValidationException::withMessages([
                'method' => 'The pet owner sent a GCash payment for this invoice. Verify or reject it under Payments first.',
            ]);
        }

        $this->bills->recordPayment(
            $bill,
            $data['method'],
            $data['method'] === 'gcash' ? $data['reference_no'] : null,
            Auth::id(),
            $data['method'] === 'gcash' ? $online : null
        );

        return redirect()->route('frontdesk.bill.show', $bill)
            ->with('success', 'Payment recorded. The digital receipt has been issued.');
    }
}