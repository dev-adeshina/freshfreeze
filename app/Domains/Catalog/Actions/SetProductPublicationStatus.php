<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Catalog\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SetProductPublicationStatus
{
    public function handle(
        User $actor,
        Product $product,
        bool $isPublished,
        RecordCatalogAudit $recordCatalogAudit,
    ): Product {
        return DB::transaction(function () use ($actor, $product, $isPublished, $recordCatalogAudit): Product {
            $previous = $product->is_published;

            $product->update(['is_published' => $isPublished]);

            $recordCatalogAudit->handle(
                $actor,
                $isPublished ? 'catalog.product.published' : 'catalog.product.unpublished',
                $product,
                ['previous_is_published' => $previous],
            );

            return $product->refresh();
        });
    }
}
