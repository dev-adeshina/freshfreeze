<?php

namespace App\Domains\Delivery\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class DeliveryZone extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'fee_kobo',
        'delivery_windows',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'fee_kobo' => 'integer',
            'delivery_windows' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $zone): void {
            if ($zone->slug === '' || $zone->slug === null) {
                $zone->slug = Str::slug($zone->name);
            }
        });
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
