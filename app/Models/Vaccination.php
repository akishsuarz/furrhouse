<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vaccination extends Model
{
    protected $fillable = [
        'pet_id', 'vet_id', 'vaccine_name', 'date_given', 'due_date',
    ];

    protected $casts = [
        'date_given' => 'date',
        'due_date' => 'date',
    ];

    public function pet() { return $this->belongsTo(Pet::class); }
    public function vet() { return $this->belongsTo(User::class, 'vet_id'); }

    // Due within the next 30 days, or already overdue.
    public function scopeDueSoon($query, int $days = 30)
    {
        return $query->whereNotNull('due_date')
            ->where('due_date', '<=', now()->addDays($days));
    }
}
