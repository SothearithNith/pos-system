<?php

namespace App\Support;

use App\Models\Product;
use App\Models\ProductComboItem;
use InvalidArgumentException;

class ComboPricing
{
    /** $chosen is [group_no => variant_id], one for each choice line. */
    public static function total(Product $combo, array $chosen, int $sets = 1): float
    {
        $lines = ProductComboItem::with('variant')
            ->where('combo_product_id', $combo->id)
            ->whereNotNull('group_no')
            ->orderBy('id')
            ->get()
            ->groupBy('group_no');

        $total = (float) $combo->base_price;

        foreach ($lines as $group => $options) {
            $picked = $options->firstWhere('variant_id', $chosen[$group] ?? null);

            if (! $picked) {
                throw new InvalidArgumentException('Choose an item for every line.');
            }

            // the first choice is included, others pay the difference
            $extra = max(0, (float) $picked->variant->price - (float) $options->first()->variant->price);
            $total += $extra * $picked->quantity;
        }

        return round($total * $sets, 2);
    }
}
