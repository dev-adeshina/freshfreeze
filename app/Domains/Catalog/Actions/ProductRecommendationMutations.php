<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Catalog\Models\ProductRecommendation;

class DeleteProductRecommendation
{
    public function handle(int $id): void
    {
        $rec = ProductRecommendation::query()->findOrFail($id);
        $rec->delete();
    }
}

class SetProductRecommendationActive
{
    public function handle(int $id, bool $active): ProductRecommendation
    {
        $rec = ProductRecommendation::query()->findOrFail($id);
        $rec->forceFill(['is_active' => $active])->save();

        return $rec->refresh();
    }
}

class ReorderProductRecommendation
{
    public function handle(int $id, int $sortOrder): ProductRecommendation
    {
        $rec = ProductRecommendation::query()->findOrFail($id);
        $rec->forceFill(['sort_order' => $sortOrder])->save();

        return $rec->refresh();
    }
}
