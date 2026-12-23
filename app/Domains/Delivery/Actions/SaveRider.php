<?php

namespace App\Domains\Delivery\Actions;

use App\Domains\Delivery\Models\Rider;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveRider
{
    /**
     * @param  array{name: string, phone: string, operational_notes?: string|null, is_active?: bool|string|int}  $attributes
     */
    public function handle(User $actor, array $attributes, ?Rider $rider = null): Rider
    {
        $this->authorize($actor);

        if ($rider === null) {
            return Rider::query()->create($attributes);
        }

        return DB::transaction(function () use ($rider, $attributes): Rider {
            $lockedRider = Rider::query()->whereKey($rider->id)->lockForUpdate()->firstOrFail();
            $lockedRider->fill($attributes)->save();

            return $lockedRider->refresh();
        });
    }

    private function authorize(User $actor): void
    {
        if (! $actor->isStaff() || ! $actor->is_active || ! $actor->hasPermission('delivery.manage')) {
            throw ValidationException::withMessages([
                'actor' => 'You are not authorized to manage riders.',
            ])->status(403);
        }
    }
}
