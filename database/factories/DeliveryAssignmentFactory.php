<?php

namespace Database\Factories;

use App\Domains\Delivery\Enums\DeliveryStatus;
use App\Domains\Delivery\Models\DeliveryAssignment;
use App\Domains\Delivery\Models\Rider;
use App\Domains\Order\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeliveryAssignment>
 */
class DeliveryAssignmentFactory extends Factory
{
    protected $model = DeliveryAssignment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'rider_id' => Rider::factory(),
            'assigned_by' => User::factory()->staff(),
            'status' => DeliveryStatus::Assigned,
            'estimated_delivery_at' => null,
            'dispatched_at' => null,
            'on_the_way_at' => null,
            'delivered_at' => null,
            'is_current' => true,
            'assigned_at' => now(),
        ];
    }
}
