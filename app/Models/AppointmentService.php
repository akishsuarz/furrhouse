<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// One service on an appointment (and its place on the visit checklist).
class AppointmentService extends Model
{
    protected $fillable = [
        'appointment_id', 'service_id', 'service_name', 'price', 'duration_minutes',
        'done_at', 'done_by',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'done_at' => 'datetime',
        ];
    }

    public function appointment() { return $this->belongsTo(Appointment::class); }
    public function service() { return $this->belongsTo(Service::class); }
    public function doneBy() { return $this->belongsTo(User::class, 'done_by'); }

    // Check-up, consultation and ER are completed by saving a consultation entry.
    // (The ER fee line has no service behind it.)
    public function getRequiresConsultationAttribute(): bool
    {
        return $this->service_id ? (bool) $this->service?->requires_consultation : true;
    }

    // Who performs it: the veterinarian or the groomer.
    public function getProviderRoleAttribute(): string
    {
        return $this->service_id ? ($this->service?->provider_role ?? 'vet') : 'vet';
    }

    public function getIsDoneAttribute(): bool
    {
        return $this->done_at !== null;
    }
}