<?php

namespace App\Domains\Delivery\Actions;

use App\Domains\Catalog\Actions\RecordCatalogAudit;
use App\Domains\Delivery\Models\DeliveryZone;
use App\Domains\Delivery\Support\DeliveryZoneWindows;
use App\Models\User;
use Illuminate\Support\Str;

class CreateDeliveryZone
{
    public function __construct(private readonly RecordCatalogAudit $recordCatalogAudit) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $actor, array $attributes): DeliveryZone
    {
        $zone = DeliveryZone::query()->create([
            'name' => trim((string) $attributes['name']),
            'slug' => Str::slug((string) ($attributes['slug'] ?? $attributes['name'])),
            'fee_kobo' => (int) $attributes['fee_kobo'],
            'delivery_windows' => DeliveryZoneWindows::normalize($attributes['delivery_windows'] ?? DeliveryZoneWindows::DEFAULTS),
            'is_active' => (bool) ($attributes['is_active'] ?? true),
            'sort_order' => (int) ($attributes['sort_order'] ?? 0),
        ]);

        $this->recordCatalogAudit->handle($actor, 'delivery_zone.created', $zone, [
            'fee_kobo' => $zone->fee_kobo,
            'is_active' => $zone->is_active,
            'delivery_windows' => $zone->delivery_windows,
        ]);

        return $zone;
    }
}
