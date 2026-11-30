<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\InventoryLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// One place where stock is taken, so the admin, the vet and the bill all behave the same.
class StockService
{
    /**
     * Takes $quantity of an item and writes it to the activity history.
     * The row is locked while we check and subtract, so two people taking
     * stock at the same time can never push it below zero.
     *
     * $petId / $appointmentId / $billable: used on a patient, so it goes on that patient's bill.
     * $billedItemId: the bill line this take belongs to (so it is not billed twice).
     * $serviceLineId: the service that was marked Done and used it (so Undo can put it back).
     */
    public function take(
        int $inventoryId,
        int $quantity,
        ?string $note,
        ?int $userId,
        ?int $petId = null,
        ?int $appointmentId = null,
        bool $billable = false,
        ?int $billedItemId = null,
        ?int $serviceLineId = null
    ): Inventory {
        $updated = DB::transaction(function () use ($inventoryId, $quantity, $note, $userId, $petId, $appointmentId, $billable, $billedItemId, $serviceLineId) {
            $item = Inventory::whereKey($inventoryId)->lockForUpdate()->firstOrFail();

            if ($quantity > $item->quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Only {$item->quantity} {$item->unit} of {$item->item_name} left in stock.",
                ]);
            }

            $item->decrement('quantity', $quantity);

            InventoryLog::create([
                'inventory_id' => $item->id,
                'quantity_taken' => $quantity,
                'taken_by' => $userId,
                'taken_at' => now(),
                'note' => $note ? trim($note) : null,
                'pet_id' => $petId,
                'appointment_id' => $appointmentId,
                'billable' => $billable,
                'billed_item_id' => $billedItemId,
                'service_line_id' => $serviceLineId,
            ]);

            return $item->fresh();
        });

        // Reached its minimum? Tell the admins (once).
        app(LowStockService::class)->check($updated);

        return $updated;
    }
}