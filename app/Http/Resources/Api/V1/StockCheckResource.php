<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockCheckResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'check_no' => $this->check_no,
            'location_id' => $this->location_id,
            'location' => $this->whenLoaded('location', fn() => [
                'id' => $this->location->id,
                'name_en' => $this->location->name_en,
                'name_kh' => $this->location->name_kh,
                'code' => $this->location->code,
            ]),
            'status' => $this->status,
            'note' => $this->note,
            'created_by' => $this->created_by,
            'approved_by' => $this->approved_by,
            'started_at' => $this->started_at,
            'completed_at' => $this->completed_at,
            'created_at' => $this->created_at,
            'items_count' => $this->whenCounted('items'),

            'summary' => $this->whenLoaded('items', function () {
                $items = $this->items;

                return [
                    'total_items' => $items->count(),
                    'counted_items' => $items->whereNotNull('counted_qty')->count(),
                    'uncounted_items' => $items->whereNull('counted_qty')->count(),
                    'items_with_difference' => $items->filter(fn($i) => $i->counted_qty !== null && $i->difference_qty !== 0)->count(),
                    'total_system_qty' => $items->sum('system_qty'),
                    'total_counted_qty' => $items->sum('counted_qty'),
                    'total_difference_qty' => $items->sum('difference_qty'),
                ];
            }),

            'items' => $this->whenLoaded('items', fn() => $this->items->sortBy('id')->values()->map(fn($i) => [
                'id' => $i->id,
                'variant_id' => $i->variant_id,
                'variant' => new VariantResource($i->variant),   // sku, barcode, names, price, product, color, size...
                'system_qty' => $i->system_qty,                     // snapshot when the check started
                'counted_qty' => $i->counted_qty,                    // entered by staff
                'difference_qty' => $i->difference_qty,                 // counted - system
                'note' => $i->note,
                'current_qty' => $i->getAttribute('current_qty'),
                'min_quantity' => $i->getAttribute('min_quantity'),
                'avg_cost' => $i->getAttribute('avg_cost'),
            ])),
        ];
    }
}
