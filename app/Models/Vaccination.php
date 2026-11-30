<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vaccination extends Model
{
    protected $fillable = [
        'pet_id', 'vet_id', 'vaccine_name', 'date_given', 'due_date',
        'status', 'is_external', 'administered_time', 'place', 'notes',
        'remind_on', 'last_reminded_at',
    ];

    protected $casts = [
        'date_given' => 'date',
        'due_date' => 'date',
        'remind_on' => 'date',
        'last_reminded_at' => 'datetime',
        'is_external' => 'boolean',
    ];

    public function pet() { return $this->belongsTo(Pet::class); }
    public function vet() { return $this->belongsTo(User::class, 'vet_id'); }

    // Due within the next 30 days, or already overdue.
    public function scopeDueSoon($query, int $days = 30)
    {
        return $query->whereNotNull('due_date')
            ->where('due_date', '<=', now()->addDays($days));
    }

    public function getIsDeclinedAttribute(): bool
    {
        return $this->status === 'declined';
    }

    // "3:30 PM" or null
    public function getTimeLabelAttribute(): ?string
    {
        return $this->administered_time
            ? \Carbon\Carbon::createFromFormat('H:i:s', substr($this->administered_time, 0, 8))->format('g:i A')
            : null;
    }

    /**
     * Where this vaccine stands: [key, label, colour].
     * $isLatest = this is the newest record of that vaccine for the pet.
     */
    public function state(bool $isLatest = true): array
    {
        if ($this->status === 'declined') {
            return $isLatest ? ['declined', 'Declined', '#b7791f'] : ['past', 'Declined earlier', '#6b675e'];
        }

        if (!$isLatest) {
            return ['past', 'Past dose', '#6b675e'];
        }

        if (!$this->due_date) {
            return ['recorded', 'Recorded', '#6b675e'];
        }

        if ($this->due_date->isPast()) {
            return ['overdue', 'Overdue', '#b04a3a'];
        }

        if ($this->due_date->lte(now()->addDays(30))) {
            return ['due_soon', 'Due soon', '#b7791f'];
        }

        return ['up_to_date', 'Up to date', '#4a7a1e'];
    }
}