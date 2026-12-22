<?php

namespace App\Domains\Catalog\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class CatalogSlugs
{
    /**
     * Generate a URL-safe, unique slug for a catalogue record.
     *
     * @param  Builder<object>  $query
     */
    public static function generate(string $name, Builder $query, string $column = 'slug'): string
    {
        $base = Str::slug($name) ?: 'item';
        $candidate = $base;
        $suffix = 2;

        while ((clone $query)->where($column, $candidate)->exists()) {
            $candidate = $base.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }
}
