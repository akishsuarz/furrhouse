<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Billing;
use App\Models\BillingItem;
use App\Models\InventoryLog;
use App\Models\Payment;
use App\Models\Pet;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

// Everything about building, finalizing and paying a bill.
class BillService
{
    // ------------------------------------------------------------------
    // Starting a bill
    // ------------------------------------------------------------------

    // One bill per appointment: if it exists already, the front desk keeps arranging that one.
    public function draftForAppointment(Appointment $appointment): Billing
    {
        $existing = Billing::where('appointment_id', $appointment->id)
            ->where('payment_status', '!=', 'void')
            ->first();

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($appointment) {
            $appointment->loadMissing('pet');

            $bill = Billing::create([
                'pet_id' => $appointment->pet_id,
                'appointment_id' => $appointment->id,
                'client_id' => $appointment->client_id ?? $appointment->pet?->owner_id,
                'payment_status' => 'draft',
            ]);

            $this->stampBillNumber($bill);
            $this->pullFromVisit($bill);

            return $bill->fresh();
        });
    }

    // A walk-in with no appointment: a bill for the pet alone.
    public function draftForPet(Pet $pet): Billing
    {
        return DB::transaction(function () use ($pet) {
            $bill = Billing::create([
                'pet_id' => $pet->id,
                'appointment_id' => null,
                'client_id' => $pet->owner_id,
                'payment_status' => 'draft',
            ]);

            $this->stampBillNumber($bill);
            $this->pullFromVisit($bill);

            return $bill->fresh();
        });
    }

    /**
     * Fills a draft from what actually happened: the appointment's services (surgery, ER fee...),
     * the medicines and supplies a vet took from stock for this patient, and anything the pet
     * owner already paid online when booking. Safe to run again: nothing is added twice.
     */
    public function pullFromVisit(Billing $bill): void
    {
        if ($bill->payment_status !== 'draft') {
            return;
        }

        // 1. Services chosen for the appointment.
        if ($bill->appointment_id) {
            $appointment = Appointment::with('services')->find($bill->appointment_id);

            foreach ($appointment?->services ?? [] as $s) {
                if ($this->hasLine($bill, 'appointment', $s->id)) {
                    continue;
                }

                $this->addLine($bill, [
                    'item_type' => stripos($s->service_name, 'surg') !== false ? 'procedure' : 'service',
                    'description' => $s->service_name,
                    'quantity' => 1,
                    'unit_price' => (float) $s->price,
                    'source' => 'appointment',
                    'source_id' => $s->id,
                ]);
            }
        }

                // 1b. A surgery or procedure the vet wrote in the consultation: the front desk sets its price.
        if ($bill->appointment_id && !$bill->billingItems()->where('item_type', 'procedure')->exists()) {
            $records = \App\Models\MedicalRecord::where('appointment_id', $bill->appointment_id)
                ->whereNotNull('procedure_performed')
                ->where('procedure_performed', '!=', '')
                ->get();

            foreach ($records as $r) {
                if ($this->hasLine($bill, 'consultation', $r->id)) {
                    continue;
                }

                $this->addLine($bill, [
                    'item_type' => 'procedure',
                    'description' => $r->procedure_performed,
                    'quantity' => 1,
                    'unit_price' => 0,
                    'source' => 'consultation',
                    'source_id' => $r->id,
                ]);
            }
        }

        // 2. Medicines and supplies already taken from stock for this patient and not billed yet.
        $logs = InventoryLog::with('inventory')
            ->where('billable', true)
            ->whereNull('billed_item_id');

        if ($bill->appointment_id) {
            $logs->where('appointment_id', $bill->appointment_id);
        } else {
            $logs->where('pet_id', $bill->pet_id)
                ->whereNull('appointment_id')
                ->where('taken_at', '>=', now()->subDay());
        }

        foreach ($logs->get() as $log) {
            $item = $log->inventory;
            if (!$item) {
                continue;
            }

            $category = mb_strtolower((string) $item->category);
            $isMedicine = str_contains($category, 'medic') || str_contains($category, 'vaccine');

            $line = $this->addLine($bill, [
                'item_type' => $isMedicine ? 'medicine' : 'supply',
                'description' => $item->item_name,
                'quantity' => (int) $log->quantity_taken,
                'unit_price' => (float) ($item->unit_price ?? 0),
                'inventory_id' => $item->id,
                'source' => 'stock',
                'source_id' => $log->id,
                'stock_deducted' => true,       // it already left the inventory when it was taken
            ]);

            $log->update(['billed_item_id' => $line->id]);
        }

        // 3. Credit anything already paid online.
        $this->applyPrepaid($bill);
    }

    // Online booking payments that were verified count towards the bill.
    public function applyPrepaid(Billing $bill): void
    {
        if ($bill->appointment_id) {
            Payment::where('appointment_id', $bill->appointment_id)
                ->where('kind', 'booking')
                ->where('status', 'paid')
                ->whereNull('billing_id')
                ->update(['billing_id' => $bill->id]);
        }

        $prepaid = Payment::where('billing_id', $bill->id)
            ->where('kind', 'booking')
            ->where('status', 'paid')
            ->sum('amount');

        $bill->update(['prepaid_amount' => $prepaid]);
    }

    // ------------------------------------------------------------------
    // Arranging a draft
    // ------------------------------------------------------------------

    public function addLine(Billing $bill, array $data): BillingItem
    {
        $this->assertDraft($bill);

        $quantity = max(1, (int) ($data['quantity'] ?? 1));
        $unit = round((float) ($data['unit_price'] ?? 0), 2);

        return $bill->billingItems()->create([
            'item_type' => $data['item_type'] ?? 'other',
            'description' => trim((string) $data['description']),
            'quantity' => $quantity,
            'unit_price' => $unit,
            'amount' => round($quantity * $unit, 2),
            'inventory_id' => $data['inventory_id'] ?? null,
            'source' => $data['source'] ?? 'manual',
            'source_id' => $data['source_id'] ?? null,
            'deduct_on_finalize' => (bool) ($data['deduct_on_finalize'] ?? false),
            'stock_deducted' => (bool) ($data['stock_deducted'] ?? false),
        ]);
    }

    public function updateLine(BillingItem $item, array $data): BillingItem
    {
        $this->assertDraft($item->billing);

        $quantity = max(1, (int) ($data['quantity'] ?? $item->quantity));
        $unit = round((float) ($data['unit_price'] ?? $item->unit_price), 2);

        $item->update([
            'description' => trim((string) ($data['description'] ?? $item->description)),
            'quantity' => $quantity,
            'unit_price' => $unit,
            'amount' => round($quantity * $unit, 2),
        ]);

        return $item;
    }

    public function removeLine(BillingItem $item): void
    {
        $this->assertDraft($item->billing);

        // A supply that was taken for this patient becomes unbilled again, so it is not lost.
        if ($item->source === 'stock' && $item->source_id) {
            InventoryLog::where('id', $item->source_id)->update(['billed_item_id' => null]);
        }

        $item->delete();
    }

    /**
     * Confinement: days = days between the admitted and discharged dates (at least 1),
     * charged at the daily rate. Pass nulls to clear it.
     */
    public function setConfinement(Billing $bill, ?string $admittedOn, ?string $dischargedOn, ?float $rate = null): void
    {
        $this->assertDraft($bill);

        $line = $bill->billingItems()->where('item_type', 'confinement')->first();

        if (!$admittedOn || !$dischargedOn) {
            $line?->delete();
            $bill->update(['admitted_on' => null, 'discharged_on' => null]);

            return;
        }

        $days = $this->confinementDays($admittedOn, $dischargedOn);
        $rate = $rate ?? (float) config('clinic.confinement_rate', 0);
        $description = 'Confinement: ' . $days . ($days === 1 ? ' day' : ' days')
            . ' (' . Carbon::parse($admittedOn)->format('M d') . ' – ' . Carbon::parse($dischargedOn)->format('M d') . ')';

        $bill->update(['admitted_on' => $admittedOn, 'discharged_on' => $dischargedOn]);

        if ($line) {
            $this->updateLine($line, ['description' => $description, 'quantity' => $days, 'unit_price' => $rate]);
        } else {
            $this->addLine($bill, [
                'item_type' => 'confinement',
                'description' => $description,
                'quantity' => $days,
                'unit_price' => $rate,
            ]);
        }
    }

    // Nov 1 to Nov 4 = 3 days. Same day = 1 day.
    public function confinementDays(string $admittedOn, string $dischargedOn): int
    {
        $from = Carbon::parse($admittedOn)->startOfDay();
        $to = Carbon::parse($dischargedOn)->startOfDay();

        return max(1, (int) $from->diffInDays($to, true));
    }

    public function setDiscountAndNotes(Billing $bill, float $discount, ?string $notes): void
    {
        $this->assertDraft($bill);

        $bill->update([
            'discount' => max(0, round($discount, 2)),
            'notes' => $notes,
        ]);
    }

    // Throws a draft away (only drafts, nothing was charged yet).
    public function deleteDraft(Billing $bill): void
    {
        $this->assertDraft($bill);

        DB::transaction(function () use ($bill) {
            InventoryLog::where('billed_item_id', '!=', null)
                ->whereIn('billed_item_id', $bill->billingItems()->pluck('id'))
                ->update(['billed_item_id' => null]);

            Payment::where('billing_id', $bill->id)->where('kind', 'booking')->update(['billing_id' => null]);

            $bill->delete();
        });
    }

    // ------------------------------------------------------------------
    // Finalizing and paying
    // ------------------------------------------------------------------

    /**
     * Locks the amounts: the bill is now awaiting payment and visible to the pet owner.
     * Items added from the inventory are taken from stock now.
     */
    public function finalize(Billing $bill, int $userId): Billing
    {
        $finalized = DB::transaction(function () use ($bill, $userId) {
            $locked = Billing::whereKey($bill->id)->lockForUpdate()->firstOrFail();

            if ($locked->payment_status !== 'draft') {
                throw ValidationException::withMessages(['bill' => 'This invoice is already finalized.']);
            }

            $items = $locked->billingItems()->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['bill' => 'Add at least one item before finalizing the invoice.']);
            }

            // A surgery or procedure must have a price before the bill is finalized.
            $unpriced = $items->first(fn ($i) => $i->item_type === 'procedure' && (float) $i->unit_price <= 0);
            if ($unpriced) {
                throw ValidationException::withMessages([
                    'bill' => "Set the price for “{$unpriced->description}” before finalizing the invoice.",
                ]);
            }

            // A GCash payment that is waiting for verification must be handled first.
            if ($locked->appointment_id && Payment::where('appointment_id', $locked->appointment_id)
                ->where('kind', 'booking')->where('status', 'submitted')->exists()) {
                throw ValidationException::withMessages([
                    'bill' => 'A GCash payment for this appointment is waiting for verification. Verify or reject it in Payments first, then finalize the invoice.',
                ]);
            }

            $this->applyPrepaid($locked);

            // Take the added supplies out of the inventory (once).
            $stock = app(StockService::class);
            foreach ($items as $item) {
                if ($item->inventory_id && $item->deduct_on_finalize && !$item->stock_deducted) {
                    $stock->take(
                        $item->inventory_id,
                        (int) $item->quantity,
                        'Billed to ' . ($locked->pet->pet_name ?? 'a patient'),
                        $userId,
                        $locked->pet_id,
                        $locked->appointment_id,
                        true,
                        $item->id
                    );
                    $item->update(['stock_deducted' => true]);
                }
            }

            // The online booking payment is replaced by this bill, so unpaid booking payments are closed.
            if ($locked->appointment_id) {
                Payment::where('appointment_id', $locked->appointment_id)
                    ->where('kind', 'booking')
                    ->whereIn('status', ['pending', 'rejected'])
                    ->update(['status' => 'cancelled']);

                Appointment::where('id', $locked->appointment_id)
                    ->whereNotIn('status', ['cancelled'])
                    ->update(['status' => 'completed']);
            }

            $locked->update([
                'payment_status' => 'unpaid',
                'finalized_at' => now(),
                'finalized_by' => $userId,
            ]);

            // Everything was already paid online: the bill is settled right away.
            $locked->refresh()->load('billingItems');
            if ($locked->balance_due <= 0) {
                $this->markPaid($locked, 'prepaid', null, $userId);
            }

            return $locked->fresh();
        });

                if ($finalized->payment_status === 'paid') {
            $this->notifyReceipt($finalized);
        } else {
            $this->notifyBillReady($finalized);
        }

        return $finalized;
    }

    // Takes a bill back to draft so the front desk can fix it (only when no payment was made yet).
    public function reopen(Billing $bill): Billing
    {
        if ($bill->payment_status !== 'unpaid') {
            throw ValidationException::withMessages(['bill' => 'Only an invoice that is awaiting payment can be edited again.']);
        }

        $inProgress = Payment::where('billing_id', $bill->id)->where('kind', 'bill')
            ->whereIn('status', ['submitted', 'paid'])->exists();

        if ($inProgress) {
            throw ValidationException::withMessages(['bill' => 'The pet owner already submitted a payment for this invoice. Verify or reject it first.']);
        }

        $bill->update(['payment_status' => 'draft', 'finalized_at' => null, 'finalized_by' => null]);

        return $bill->fresh();
    }

    /**
     * Cash received at the clinic, or a verified GCash payment: the bill is paid and the
     * digital receipt is issued. $payment is the online payment row, when there is one.
     */
    public function recordPayment(Billing $bill, string $method, ?string $reference, ?int $userId, ?Payment $payment = null): Billing
    {
        $paid = DB::transaction(function () use ($bill, $method, $reference, $userId, $payment) {
            $locked = Billing::whereKey($bill->id)->lockForUpdate()->firstOrFail();

            if ($locked->payment_status !== 'unpaid') {
                throw ValidationException::withMessages([
                    'bill' => $locked->payment_status === 'paid' ? 'This invoice is already paid.' : 'Finalize the invoice before taking payment.',
                ]);
            }

            $this->markPaid($locked, $method, $reference, $userId);

            if ($payment) {
                $payment->update([
                    'billing_id' => $locked->id,
                    'status' => 'paid',
                    'verified_by' => $userId,
                    'verified_at' => now(),
                    'paid_at' => now(),
                    'reference_no' => $reference ?: $payment->reference_no,
                ]);
            }

            return $locked->fresh();
        });

        $this->notifyReceipt($paid);

        return $paid;
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function markPaid(Billing $bill, string $method, ?string $reference, ?int $userId): void
    {
        $bill->update([
            'payment_status' => 'paid',
            'payment_method' => $method,
            'reference_no' => $reference,
            'paid_at' => now(),
            'payment_date' => today(),
            'received_by' => $userId,
            'receipt_no' => $this->receiptNumber($bill),
            'receipt_issued_at' => now(),
        ]);
    }

    // FH-2026-000123
    private function receiptNumber(Billing $bill): string
    {
        return config('clinic.receipt_prefix', 'FH') . '-' . now()->year . '-' . str_pad((string) $bill->id, 6, '0', STR_PAD_LEFT);
    }

    private function stampBillNumber(Billing $bill): void
    {
        $bill->update(['bill_no' => 'INV-' . str_pad((string) $bill->id, 6, '0', STR_PAD_LEFT)]);
    }

    private function hasLine(Billing $bill, string $source, int $sourceId): bool
    {
        return $bill->billingItems()->where('source', $source)->where('source_id', $sourceId)->exists();
    }

    private function assertDraft(Billing $bill): void
    {
        if ($bill->payment_status !== 'draft') {
            throw ValidationException::withMessages(['bill' => 'This invoice is finalized. Open it for editing first.']);
        }
    }

        // "Your bill is ready": the pet owner can pay it online.
    private function notifyBillReady(Billing $bill): void
    {
        $bill->loadMissing('client', 'pet', 'billingItems');

        if (!$bill->client) {
            return;      // walk-in owners have no account to notify
        }

        try {
            $bill->client->notify(new \App\Notifications\BillReady($bill));
        } catch (\Throwable $e) {
            Log::warning('Invoice notification failed: ' . $e->getMessage());
        }
    }
    
    // The receipt notification arrives with the receipts batch. Until then this does nothing.
    private function notifyReceipt(Billing $bill): void
    {
        $class = \App\Notifications\ReceiptIssued::class;

        if (!class_exists($class)) {
            return;
        }

        $bill->loadMissing('client', 'pet', 'billingItems');

        if (!$bill->client) {
            return;      // walk-in owners have no account to notify
        }

        try {
            $bill->client->notify(new $class($bill));
        } catch (\Throwable $e) {
            Log::warning('Receipt notification failed: ' . $e->getMessage());
        }
    }
}