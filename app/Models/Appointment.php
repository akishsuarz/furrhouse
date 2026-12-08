<?php

namespace App\Models;

use App\Services\ScheduleService;
use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    protected $fillable = [
        'pet_id', 'client_id', 'vet_id', 'groomer_id', 'service_type',
        'appointment_date', 'appointment_time', 'status', 'notes',
        'slot_count', 'needs_vet', 'needs_groomer', 'is_emergency', 'arrive_by',
    ];

    protected function casts(): array
    {
        return [
            'needs_vet' => 'boolean',
            'needs_groomer' => 'boolean',
            'is_emergency' => 'boolean',
            'arrive_by' => 'datetime',
            'no_show_at' => 'datetime',
        ];
    }

    public function pet() { return $this->belongsTo(Pet::class); }
    public function client() { return $this->belongsTo(User::class, 'client_id'); }
    public function vet() { return $this->belongsTo(User::class, 'vet_id'); }
    public function groomer() { return $this->belongsTo(User::class, 'groomer_id'); }
    public function bill() { return $this->hasOne(Billing::class); }
    public function medicalRecord() { return $this->hasOne(MedicalRecord::class); }

    // The services picked at booking time (an appointment can have several).
    public function services() { return $this->hasMany(AppointmentService::class); }
    public function payment() { return $this->hasOne(Payment::class); }

    // Paid online when booking (or a GCash payment is waiting to be checked). The clinic gives no refunds,
    // so such an appointment cannot be cancelled: it can be rescheduled or, if the owner does not come, marked no-show.
    public function isPrepaid(): bool
    {
        return Payment::where('appointment_id', $this->id)
            ->where('kind', 'booking')
            ->whereIn('status', ['paid', 'submitted'])
            ->exists();
    }

    // Sum of all selected services. Older appointments have none, so these are 0 for them.
    public function getTotalAmountAttribute(): float
    {
        return (float) $this->services->sum('price');
    }

    public function getTotalDurationAttribute(): int
    {
        return (int) $this->services->sum('duration_minutes');
    }

    // "9:00 – 10:00 AM", or for an ER visit "ER · arrive by 3:42 PM".
    public function getTimeRangeAttribute(): string
    {
        if ($this->is_emergency) {
            return 'ER · arrive by ' . ($this->arrive_by ? $this->arrive_by->format('g:i A') : '—');
        }

        $hour = (int) substr((string) $this->appointment_time, 0, 2);

        return ScheduleService::slotLabel($hour, max(1, (int) $this->slot_count));
    }
}