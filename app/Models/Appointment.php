<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    protected $fillable = [
        'pet_id', 'client_id', 'vet_id', 'service_type',
        'appointment_date', 'appointment_time', 'status', 'notes',
    ];

    public function pet() { return $this->belongsTo(Pet::class); }
    public function client() { return $this->belongsTo(User::class, 'client_id'); }
    public function vet() { return $this->belongsTo(User::class, 'vet_id'); }
    public function bill() { return $this->hasOne(Billing::class); }
    public function medicalRecord() { return $this->hasOne(MedicalRecord::class); }
}
