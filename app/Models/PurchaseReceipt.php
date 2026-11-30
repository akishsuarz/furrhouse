<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// A restock receipt: what the clinic bought from a supplier to refill the inventory.
class PurchaseReceipt extends Model
{
    protected $fillable = [
        'receipt_no', 'supplier', 'purchased_on', 'payment_method',
        'total_cost', 'notes', 'attachment_path', 'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'purchased_on' => 'date',
            'total_cost' => 'decimal:2',
        ];
    }

    public function items() { return $this->hasMany(PurchaseReceiptItem::class); }
    public function recorder() { return $this->belongsTo(User::class, 'recorded_by'); }

    public function getAttachmentUrlAttribute(): ?string
    {
        return $this->attachment_path ? asset('storage/' . $this->attachment_path) : null;
    }

    public function getPaymentMethodLabelAttribute(): ?string
    {
        return match ($this->payment_method) {
            'cash' => 'Cash',
            'gcash' => 'GCash',
            'bank_transfer' => 'Bank transfer',
            'other' => 'Other',
            default => null,
        };
    }
}