<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Catalog\Models\CatalogAudit;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class RecordCatalogAudit
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function handle(User $actor, string $event, Model $subject, array $metadata = []): CatalogAudit
    {
        return CatalogAudit::query()->create([
            'user_id' => $actor->id,
            'event' => $event,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'metadata' => $metadata === [] ? null : $metadata,
        ]);
    }
}
