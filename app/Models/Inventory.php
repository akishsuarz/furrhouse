<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inventory extends Model
{
    protected $table = 'inventory';

    protected $fillable = [
        'item_name', 'category', 'quantity', 'unit', 'reorder_level', 'expiry_date',
        'unit_price', 'low_stock_alerted_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'reorder_level' => 'integer',
            'expiry_date' => 'date',
            'unit_price' => 'decimal:2',
            'low_stock_alerted_at' => 'datetime',
        ];
    }

    public function logs() { return $this->hasMany(InventoryLog::class); }

    // At or below the minimum stock.
    public function scopeLowStock($query)
    {
        return $query->whereColumn('quantity', '<=', 'reorder_level');
    }

    // ok | low | critical | out_of_stock
    public function getStatusAttribute(): string
    {
        if ($this->quantity <= 0) {
            return 'out_of_stock';
        }

        if ($this->quantity <= $this->reorder_level / 2) {
            return 'critical';
        }

        return $this->quantity <= $this->reorder_level ? 'low' : 'ok';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'out_of_stock' => 'Out of Stock',
            'critical' => 'Critical',
            'low' => 'Low Stock',
            default => 'Well Stocked',
        };
    }
}