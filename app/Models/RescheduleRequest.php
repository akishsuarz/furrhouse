<?php

namespace App\Models;

use App\Services\ScheduleService;
use Illuminate\Database\Eloquent\Model;

// A request (or a record) of moving an appointment to another date and time.
class RescheduleRequest extends Model
{
    protected $fillable = [
        'appointment_id', 'client_id', 'source', 'status',
        'old_date', 'old_time', 'new_date', 'new_time',
        'reason', 'decision_note', 'decided_by', 'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'old_date' => 'date',
            'new_date' => 'date',
            'decided_at' => 'datetime',
        ];
    }

    public function appointment() { return $this->belongsTo(Appointment::class); }
    public function client() { return $this->belongsTo(User::class, 'client_id'); }
    public function decider() { return $this->belongsTo(User::class, 'decided_by'); }

    private function label(string $time): string
    {
        $slots = max(1, (int) ($this->appointment->slot_count ?? 1));

        return ScheduleService::slotLabel((int) substr($time, 0, 2), $slots);
    }

    // "Dec 10, 2026 · 9:00 – 10:00 AM"
    public function getOldWhenAttribute(): string
    {
        return $this->old_date->format('M d, Y') . ' · ' . $this->label($this->old_time);
    }

    public function getNewWhenAttribute(): string
    {
        return $this->new_date->format('M d, Y') . ' · ' . $this->label($this->new_time);
    }
}