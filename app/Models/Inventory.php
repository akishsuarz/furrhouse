<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inventory extends Model
{
    protected $table = 'inventory';

    protected $fillable = [
        'item_name', 'category', 'quantity', 'unit', 'reorder_level', 'expiry_date',
    ];

    protected function casts(): array
    {
        return ['expiry_date' => 'date'];
    }

    public function isLowStock(): bool
    {
        return $this->quantity <= $this->reorder_level;
    }

    // Four-tier status matching the mockup: Out of Stock, Critical, Low, OK.
    public function getStatusAttribute(): string
    {
        if ($this->quantity <= 0) return 'out_of_stock';
        if ($this->quantity <= $this->reorder_level * 0.3) return 'critical';
        if ($this->quantity <= $this->reorder_level) return 'low';
        return 'ok';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'out_of_stock' => 'Out of Stock',
            'critical' => 'Critical',
            'low' => 'Low',
            default => 'OK',
        };
    }
}
