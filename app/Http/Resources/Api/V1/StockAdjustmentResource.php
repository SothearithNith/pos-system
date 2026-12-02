<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockAdjustmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'adjustment_no'  => $this->adjustment_no,
            'location_id'    => $this->location_id,
            'location'       => $this->whenLoaded('location', fn() => [
                'id' => $this->location->id,
                'name_en' => $this->location->name_en,
                'code' => $this->location->code,
            ]),
            'stock_check_id' => $this->stock_check_id,
            'reason'         => $this->reason,
            'status'         => $this->status,
            'note'           => $this->note,
            'created_by'     => $this->created_by,
            'approved_by'    => $this->approved_by,
            'approved_at'    => $this->approved_at,
            'created_at'     => $this->created_at,
            'items_count'    => $this->whenCounted('items'),
            'items'          => $this->whenLoaded('items', fn() => $this->items->map(fn($i) => [
                'id'             => $i->id,
                'variant_id'     => $i->variant_id,
                'variant'        => new VariantResource($i->variant),
                'qty_before'     => $i->qty_before,
                'qty_after'      => $i->qty_after,
                'difference_qty' => $i->difference_qty,
                'unit_cost'      => $i->unit_cost,
                'note'           => $i->note,
            ])),
        ];
    }
}
