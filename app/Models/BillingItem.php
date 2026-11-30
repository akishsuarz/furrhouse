<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

// One line on a bill. "amount" is the line total (quantity x unit price).
class BillingItem extends Model
{
    public const TYPES = [
        'service' => 'Service',
        'procedure' => 'Surgery / procedure',
        'medicine' => 'Medicine',
        'supply' => 'Supply',
        'confinement' => 'Confinement',
        'other' => 'Other',
    ];

    protected $fillable = [
        'billing_id', 'item_type', 'description', 'quantity', 'unit_price', 'amount',
        'inventory_id', 'source', 'source_id', 'deduct_on_finalize', 'stock_deducted',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'amount' => 'decimal:2',
            'deduct_on_finalize' => 'boolean',
            'stock_deducted' => 'boolean',
        ];
    }

    public function billing() { return $this->belongsTo(Billing::class); }
    public function inventory() { return $this->belongsTo(Inventory::class); }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->item_type] ?? 'Other';
    }

    // When the procedure took place: the appointment date, otherwise when the bill was made.
    public function getPerformedOnAttribute(): Carbon
    {
        $bill = $this->billing;

        if ($bill?->appointment) {
            return Carbon::parse($bill->appointment->appointment_date);
        }

        return Carbon::parse($bill?->finalized_at ?? $bill?->created_at ?? now());
    }

    // Every surgery or procedure on a pet's bills (drafts and voided bills are left out).
    public static function proceduresForPet(int $petId)
    {
        return static::with('billing.appointment.vet')
            ->where('item_type', 'procedure')
            ->whereHas('billing', fn ($q) => $q->where('pet_id', $petId)->whereNotIn('payment_status', ['draft', 'void']))
            ->get()
            ->sortByDesc(fn ($i) => $i->performed_on->timestamp)
            ->values();
    }
}