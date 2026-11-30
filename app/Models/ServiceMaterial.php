<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// An inventory item a service uses, and how many of it.
class ServiceMaterial extends Model
{
    protected $fillable = ['service_id', 'inventory_id', 'quantity', 'billable'];

    protected function casts(): array
    {
        return ['billable' => 'boolean'];
    }

    public function service() { return $this->belongsTo(Service::class); }
    public function inventory() { return $this->belongsTo(Inventory::class); }
}