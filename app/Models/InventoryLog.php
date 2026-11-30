<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryLog extends Model
{
    protected $fillable = [
        'inventory_id', 'quantity_taken', 'taken_by', 'taken_at', 'note',
        'pet_id', 'appointment_id', 'billable', 'billed_item_id',
    ];

    protected function casts(): array
    {
        return [
            'taken_at' => 'datetime',
            'billable' => 'boolean',
        ];
    }

    public function inventory() { return $this->belongsTo(Inventory::class); }
    public function takenBy() { return $this->belongsTo(User::class, 'taken_by'); }
    public function pet() { return $this->belongsTo(Pet::class); }
    public function appointment() { return $this->belongsTo(Appointment::class); }
}