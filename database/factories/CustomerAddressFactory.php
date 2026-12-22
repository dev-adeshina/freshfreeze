<?php

namespace Database\Factories;

use App\Domains\Customer\Models\CustomerAddress;
use App\Domains\Customer\Support\DeliveryZones;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerAddress>
 */
class CustomerAddressFactory extends Factory
{
    /** @var class-string<CustomerAddress> */
    protected $model = CustomerAddress::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->customer(),
            'label' => fake()->randomElement(['Home', 'Work', 'Family']),
            'street' => fake()->streetAddress(),
            'city' => 'Ibadan',
            'state' => 'Oyo',
            'delivery_zone' => fake()->randomElement(DeliveryZones::all()),
            'landmark' => null,
            'notes' => null,
            'is_default' => false,
        ];
    }
}
