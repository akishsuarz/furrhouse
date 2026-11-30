<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicalRecord extends Model
{
    protected $fillable = [
        'pet_id', 'vet_id', 'appointment_id', 'record_date',
        'reason', 'findings', 'weight_kg', 'temperature_c',
        'diagnosis', 'treatment', 'prescription', 'vaccination', 'follow_up_date',
    ];

    protected function casts(): array
    {
        return [
            'weight_kg' => 'decimal:2',
            'temperature_c' => 'decimal:1',
            'follow_up_date' => 'date',
        ];
    }

    public function pet() { return $this->belongsTo(Pet::class); }
    public function vet() { return $this->belongsTo(User::class, 'vet_id'); }
    public function appointment() { return $this->belongsTo(Appointment::class); }
    public function prescriptionItems() { return $this->hasMany(PrescriptionItem::class); }
}