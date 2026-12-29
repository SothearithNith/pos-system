<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductComboItem;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/** For the sale screen: what can be chosen in a combo, and what to take out of stock. */
class ComboSelection
{
    /** One entry per line of the set. "choose" is true when the cashier must pick. */
    public function lines(Product $combo): Collection
    {
        return ProductComboItem::with(['variant.product', 'variant.size', 'variant.color'])
            ->where('combo_product_id', $combo->id)
            ->orderBy('id')
            ->get()
            ->groupBy(fn($r) => $r->group_no === null ? "v{$r->variant_id}" : "g{$r->group_no}")
            ->map(function ($rows) {
                $choose = $rows->count() > 1;
                $variants = $rows->pluck('variant')->filter();

                return [
                    'name' => $rows->first()->group_name ?: $variants->first()?->product?->name_en,
                    'quantity' => (int) $rows->first()->quantity,
                    'choose' => $choose,
                    'options' => ($choose ? $variants->where('is_active', true) : $variants)->values(),
                ];
            });
    }

    /**
     * $picks = [lineKey => [variantId => quantity]], only needed for lines to choose.
     * Returns [variantId => quantity] to take out of stock.
     */
    public function resolve(Product $combo, array $picks, int $sets = 1): array
    {
        $take = [];

        foreach ($this->lines($combo) as $key => $line) {
            $chosen = $line['choose']
                ? array_filter(array_map('intval', $picks[$key] ?? []), fn($q) => $q > 0)
                : $line['options']->mapWithKeys(fn($v) => [$v->id => $line['quantity']])->all();

            $allowed = $line['options']->pluck('id')->all();

            if (array_diff(array_keys($chosen), $allowed) || array_sum($chosen) !== $line['quantity']) {
                throw ValidationException::withMessages([
                    "picks.$key" => __('Choose :count for :name.', ['count' => $line['quantity'], 'name' => $line['name']]),
                ]);
            }

            foreach ($chosen as $variantId => $quantity) {
                $take[$variantId] = ($take[$variantId] ?? 0) + $quantity * $sets;
            }
        }

        return $take;
    }
}
