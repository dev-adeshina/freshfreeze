<?php

namespace Database\Factories;

use App\Domains\Delivery\Models\Rider;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rider>
 */
class RiderFactory extends Factory
{
    protected $model = Rider::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => '+23480'.fake()->unique()->numerify('########'),
            'operational_notes' => null,
            'is_active' => true,
        ];
    }
}
