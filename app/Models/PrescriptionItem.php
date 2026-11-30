<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// One medicine on a prescription.
class PrescriptionItem extends Model
{
    protected $fillable = [
        'medical_record_id', 'medicine_name', 'dosage', 'frequency',
        'duration', 'instructions', 'inventory_id', 'quantity_dispensed',
    ];

    public function record() { return $this->belongsTo(MedicalRecord::class, 'medical_record_id'); }
    public function inventory() { return $this->belongsTo(Inventory::class); }
}