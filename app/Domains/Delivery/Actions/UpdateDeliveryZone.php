<?php

namespace App\Domains\Delivery\Actions;

use App\Domains\Catalog\Actions\RecordCatalogAudit;
use App\Domains\Delivery\Models\DeliveryZone;
use App\Domains\Delivery\Support\DeliveryZoneWindows;
use App\Models\User;
use Illuminate\Support\Str;

class UpdateDeliveryZone
{
    public function __construct(private readonly RecordCatalogAudit $recordCatalogAudit) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $actor, DeliveryZone $zone, array $attributes): DeliveryZone
    {
        $before = $zone->only(['name', 'slug', 'fee_kobo', 'delivery_windows', 'is_active', 'sort_order']);

        $zone->fill([
            'name' => trim((string) $attributes['name']),
            'slug' => Str::slug((string) ($attributes['slug'] ?? $attributes['name'])),
            'fee_kobo' => (int) $attributes['fee_kobo'],
            'delivery_windows' => DeliveryZoneWindows::normalize($attributes['delivery_windows'] ?? []),
            'is_active' => (bool) ($attributes['is_active'] ?? false),
            'sort_order' => (int) ($attributes['sort_order'] ?? 0),
        ])->save();

        $after = $zone->fresh()?->only(array_keys($before)) ?? [];

        $this->recordCatalogAudit->handle($actor, 'delivery_zone.updated', $zone, [
            'before' => $before,
            'after' => $after,
        ]);

        return $zone->refresh();
    }
}
