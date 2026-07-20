<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicalRecord extends Model
{
    protected $fillable = [
        'pet_id', 'vet_id', 'appointment_id', 'diagnosis',
        'treatment', 'prescription', 'vaccination', 'record_date',
    ];

    public function pet() { return $this->belongsTo(Pet::class); }
    public function vet() { return $this->belongsTo(User::class, 'vet_id'); }
    public function appointment() { return $this->belongsTo(Appointment::class); }
}
