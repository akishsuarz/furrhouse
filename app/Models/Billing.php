<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// A bill. Its life: draft (the front desk arranges it) -> unpaid (finalized) -> paid.
class Billing extends Model
{
    protected $table = 'billing';

    protected $fillable = [
        'pet_id', 'appointment_id', 'client_id', 'bill_no',
        // Old bills stored three lump sums; new bills use the lines instead.
        'service_fee', 'medicine_fee', 'other_fee',
        'discount', 'prepaid_amount', 'notes',
        'payment_status', 'payment_date', 'payment_method', 'reference_no', 'paid_at',
        'finalized_at', 'finalized_by', 'received_by', 'receipt_no', 'receipt_issued_at',
        'admitted_on', 'discharged_on',
    ];

    protected function casts(): array
    {
        return [
            'discount' => 'decimal:2',
            'prepaid_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'finalized_at' => 'datetime',
            'receipt_issued_at' => 'datetime',
            'admitted_on' => 'date',
            'discharged_on' => 'date',
        ];
    }

    public function pet() { return $this->belongsTo(Pet::class); }
    public function appointment() { return $this->belongsTo(Appointment::class); }
    public function client() { return $this->belongsTo(User::class, 'client_id'); }
    public function billingItems() { return $this->hasMany(BillingItem::class); }
    public function payments() { return $this->hasMany(Payment::class); }
    public function finalizer() { return $this->belongsTo(User::class, 'finalized_by'); }
    public function receiver() { return $this->belongsTo(User::class, 'received_by'); }

    // Bills the pet owner may see (not drafts, not voided).
    public function scopeVisibleToOwner($query)
    {
        return $query->whereNotIn('payment_status', ['draft', 'void']);
    }

    // Sum of all lines (old bills without lines fall back to their lump sums).
    public function getSubtotalAttribute(): float
    {
        if ($this->billingItems->isNotEmpty()) {
            return (float) $this->billingItems->sum('amount');
        }

        return (float) ($this->service_fee + $this->medicine_fee + $this->other_fee);
    }

    // What the bill costs after the discount.
    public function getTotalAmountAttribute(): float
    {
        return max(0, round($this->subtotal - (float) $this->discount, 2));
    }

    // What is still to be paid after the amount already paid online when booking.
    public function getBalanceDueAttribute(): float
    {
        return max(0, round($this->total_amount - (float) $this->prepaid_amount, 2));
    }

    public function getIsDraftAttribute(): bool { return $this->payment_status === 'draft'; }
    public function getIsPaidAttribute(): bool { return $this->payment_status === 'paid'; }

    public function getHasSurgeryAttribute(): bool
    {
        return $this->billingItems->contains('item_type', 'procedure');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->payment_status) {
            'draft' => 'Being prepared',
            'unpaid' => 'Awaiting payment',
            'paid' => 'Paid',
            'void' => 'Void',
            default => ucfirst((string) $this->payment_status),
        };
    }

    public function getPaymentMethodLabelAttribute(): ?string
    {
        return match ($this->payment_method) {
            'cash' => 'Cash',
            'gcash' => 'GCash',
            'maya' => 'Maya (sandbox test)',
            'prepaid' => 'Paid online when booking',
            default => $this->payment_method,
        };
    }
}