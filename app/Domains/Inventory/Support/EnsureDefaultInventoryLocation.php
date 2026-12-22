<?php

namespace App\Domains\Inventory\Support;

use App\Domains\Inventory\Models\InventoryLocation;

class EnsureDefaultInventoryLocation
{
    public function handle(): InventoryLocation
    {
        return InventoryLocation::query()->firstOrCreate(
            ['code' => 'IBADAN-MAIN'],
            [
                'name' => 'Ibadan Main Warehouse',
                'city' => 'Ibadan',
                'is_active' => true,
                'is_default' => true,
            ],
        );
    }
}
