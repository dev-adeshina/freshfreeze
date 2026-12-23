<?php

namespace Database\Factories;

use App\Domains\Order\Enums\OrderChannel;
use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_number' => 'FF-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)),
            'customer_id' => User::factory()->customer(),
            'channel' => OrderChannel::Web,
            'status' => OrderStatus::PendingPayment,
            'customer_name' => fake()->name(),
            'customer_phone' => '+2348'.fake()->numerify('#########'),
            'customer_email' => null,
            'delivery_address_id' => null,
            'delivery_zone' => 'Bodija',
            'delivery_window' => 'ASAP',
            'delivery_street' => fake()->streetAddress(),
            'delivery_city' => 'Ibadan',
            'delivery_state' => 'Oyo',
            'delivery_landmark' => null,
            'delivery_notes' => null,
            'subtotal_kobo' => 650000,
            'discount_kobo' => 0,
            'delivery_fee_kobo' => 150000,
            'total_kobo' => 800000,
            'currency' => 'NGN',
            'is_pre_order' => false,
            'idempotency_key' => null,
        ];
    }
}
