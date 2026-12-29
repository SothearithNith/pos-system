<?php

namespace App\Livewire\Concerns;

use App\Models\Variant;
use Illuminate\Support\Str;

trait BuildsVariants
{
    /** A readable SKU that is not used yet. */
    protected function uniqueSku(array $parts): string
    {
        $base = Str::limit(Str::slug(implode(' ', array_filter($parts))) ?: 'sku', 80, '');
        $sku = $base;

        while (Variant::whereRaw('lower(sku) = ?', [$sku])->exists()) {
            $sku = $base . '-' . Str::lower(Str::random(4));
        }

        return $sku;
    }
}
