<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// The price of a service for one pet size (e.g. Grooming for a Large pet).
class ServiceSizePrice extends Model
{
    protected $fillable = ['service_id', 'size', 'price'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2'];
    }

    public function service() { return $this->belongsTo(Service::class); }
}