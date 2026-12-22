<?php

namespace App\Http\Resources\Customer;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/** @mixin User */
class CustomerProfileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $addresses = $this->relationLoaded('addresses') ? $this->addresses : null;
        $defaultAddress = $addresses instanceof Collection
            ? $addresses->firstWhere('is_default')
            : null;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'phone_verified_at' => $this->phone_verified_at?->toIso8601String(),
            'email' => $this->email,
            'email_verified_at' => $this->email_verified_at?->toIso8601String(),
            'default_address_id' => $defaultAddress?->id,
        ];
    }
}
