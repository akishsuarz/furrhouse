<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// A payment. kind = 'booking': paid online when booking an appointment (it is credited on the
// bill later). kind = 'bill': the pet owner paying a finalized bill online (appointment_id stays empty).
// Flow: pending -> paid (Maya sandbox pays at once), or pending -> submitted -> paid (manual GCash).
class Payment extends Model
{
    protected $fillable = [
        'appointment_id', 'billing_id', 'kind', 'client_id', 'amount', 'method', 'status',
        'reference_no', 'proof_path', 'submitted_at',
        'verified_by', 'verified_at', 'rejection_reason', 'paid_at',
        'provider', 'provider_ref', 'request_ref',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function appointment() { return $this->belongsTo(Appointment::class); }
    public function bill() { return $this->belongsTo(Billing::class, 'billing_id'); }
    public function client() { return $this->belongsTo(User::class, 'client_id'); }
    public function verifier() { return $this->belongsTo(User::class, 'verified_by'); }

    public function getMethodLabelAttribute(): string
    {
        return match ($this->method) {
            'gcash' => 'GCash',
            'maya' => 'Maya (sandbox test)',
            default => 'Cash',
        };
    }

    // Short name for sentences: "Your Maya payment...", "Your GCash payment..."
    public function getMethodNameAttribute(): string
    {
        return match ($this->method) {
            'gcash' => 'GCash',
            'maya' => 'Maya',
            default => 'Cash',
        };
    }

    // Maya confirms by itself; GCash needs the front desk to check the reference number.
    public function getIsMayaAttribute(): bool
    {
        return $this->method === 'maya';
    }

    // Receipt number for an online booking payment (bills have their own receipt number).
    public function getReceiptNoAttribute(): string
    {
        return config('clinic.receipt_prefix', 'FH') . '-P' . str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'submitted' => 'Waiting for verification',
            'paid' => 'Paid',
            'rejected' => 'Rejected',
            'cancelled' => 'Cancelled',
            default => 'Awaiting payment',
        };
    }

    // Screenshot the client attached (if any).
    public function getProofUrlAttribute(): ?string
    {
        return $this->proof_path ? asset('storage/' . $this->proof_path) : null;
    }
}