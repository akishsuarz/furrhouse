<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inventory extends Model
{
    protected $table = 'inventory';

    protected $fillable = [
        'item_name', 'category', 'quantity', 'unit', 'reorder_level',
    ];

    public function isLowStock(): bool
    {
        return $this->quantity <= $this->reorder_level;
    }
}
