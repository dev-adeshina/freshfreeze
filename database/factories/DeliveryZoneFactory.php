<?php

namespace Database\Factories;

use App\Domains\Delivery\Models\DeliveryZone;
use App\Domains\Delivery\Support\DeliveryZoneWindows;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DeliveryZone>
 */
class DeliveryZoneFactory extends Factory
{
    protected $model = DeliveryZone::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->city();

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'fee_kobo' => fake()->numberBetween(100000, 250000),
            'delivery_windows' => DeliveryZoneWindows::DEFAULTS,
            'is_active' => true,
            'sort_order' => fake()->numberBetween(1, 100),
        ];
    }
}
