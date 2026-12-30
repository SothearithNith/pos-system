<?php

namespace App\Services;

use App\Exceptions\StockException;
use App\Models\Stock;
use App\Models\Variant;
use Illuminate\Support\Collection;

class ComboResolver
{
    /** A fixed item is a line with one option; a choice line has several. */
    public function lines(Variant $combo): Collection
    {
        $combo->loadMissing('product.comboItems.variant.product', 'product.comboItems.variant.size', 'product.comboItems.variant.color');

        return $combo->product->comboItems->filter(fn ($i) => $i->variant)
            ->groupBy(fn ($i) => $i->group_no ?? "v{$i->variant_id}");
    }

    /** What one set contains. $choices = [group_no => variant_id] */
    public function resolve(Variant $combo, array $choices, bool $strict = true): array
    {
        $out = [];

        foreach ($this->lines($combo) as $rows) {
            $group = $rows->first()->group_no;
            $row = $group === null ? $rows->first() : $rows->firstWhere('variant_id', $choices[$group] ?? null);

            if (! $row) {
                if ($strict) {
                    throw new StockException("Choose every option for {$combo->product->name_en}.");
                }
                continue;
            }

            $v = $row->variant;
            $out[] = [
                'group' => $group,
                'variant_id' => $v->id,
                'quantity' => (int) $row->quantity,
                'label' => collect([$v->product?->name_en, $v->color?->name_en, $v->size?->name_en])->filter()->implode(' / '),
                'cost' => (float) $v->cost_price,
                'service' => (int) ($v->product?->type ?? 0) === 1,
            ];
        }

        return $out;
    }

    /** Sets that can be sold. An unchosen line counts its best option. */
    public function maxSets(Variant $combo, array $choices, ?int $locationId): int
    {
        $lines = $this->lines($combo);
        $stock = Stock::withoutGlobalScopes()
            ->whereIn('variant_id', $lines->flatten()->pluck('variant_id'))
            ->when($locationId, fn ($q) => $q->where('location_id', $locationId))
            ->get()->groupBy('variant_id')->map->sum('quantity');
        $max = 999999;

        foreach ($lines as $rows) {
            $group = $rows->first()->group_no;
            $options = isset($choices[$group]) ? $rows->where('variant_id', $choices[$group]) : $rows;

            $max = min($max, (int) $options->max(fn ($r) => (int) ($r->variant->product?->type ?? 0) === 1
                ? 999999
                : intdiv(max(0, (int) ($stock[$r->variant_id] ?? 0)), max(1, (int) $r->quantity))));
        }

        return $max;
    }
}
