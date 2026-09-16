<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryLog extends Model
{
    protected $fillable = ['inventory_id', 'quantity_taken', 'taken_by', 'taken_at'];

    protected function casts(): array
    {
        return ['taken_at' => 'datetime'];
    }

    public function inventory() { return $this->belongsTo(Inventory::class); }
    public function takenBy() { return $this->belongsTo(User::class, 'taken_by'); }
}
