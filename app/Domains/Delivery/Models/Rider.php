<?php

namespace App\Domains\Delivery\Models;

use Database\Factories\RiderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rider extends Model
{
    /** @use HasFactory<RiderFactory> */
    use HasFactory;

    protected static function newFactory(): RiderFactory
    {
        return RiderFactory::new();
    }

    protected $fillable = [
        'name',
        'phone',
        'operational_notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<DeliveryAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(DeliveryAssignment::class);
    }

    /**
     * @return HasMany<DeliveryAssignmentHistory, $this>
     */
    public function assignmentHistory(): HasMany
    {
        return $this->hasMany(DeliveryAssignmentHistory::class, 'to_rider_id');
    }
}
