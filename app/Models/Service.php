<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = [
        'name', 'description', 'category', 'species', 'duration_minutes',
        'price', 'size_based_pricing', 'is_active', 'sort_order',
        'provider_role', 'online_bookable', 'requires_consultation',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'size_based_pricing' => 'boolean',
            'is_active' => 'boolean',
            'online_bookable' => 'boolean',
            'requires_consultation' => 'boolean',
        ];
    }

    public function sizePrices() { return $this->hasMany(ServiceSizePrice::class); }

        public function materials() { return $this->hasMany(ServiceMaterial::class); }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // Services pet owners may book themselves (e.g. not Surgery).
    public function scopeOnlineBookable($query)
    {
        return $query->where('online_bookable', true);
    }

    // Price for a pet of the given size. Services without size pricing always use the base price.
    public function priceForSize(?string $size): float
    {
        if (!$this->size_based_pricing) {
            return (float) $this->price;
        }

        $row = $this->sizePrices->firstWhere('size', $size);

        return (float) ($row->price ?? $this->price);
    }

    // Size -> price map, e.g. for the booking page.
    public function sizePriceMap(): array
    {
        return $this->sizePrices->pluck('price', 'size')->map(fn ($p) => (float) $p)->all();
    }
}