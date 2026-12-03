<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockCheckResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $lines = $this->getAttribute('lines'); // set by StockCheckController::present()

        return [
            'id'          => $this->id,
            'check_no'    => $this->check_no,
            'location_id' => $this->location_id,
            'location'    => $this->whenLoaded('location', fn() => [
                'id' => $this->location->id,
                'name_en' => $this->location->name_en,
                'name_kh' => $this->location->name_kh,
                'code' => $this->location->code,
            ]),
            'status'       => $this->status,
            'note'         => $this->note,
            'created_by'   => $this->created_by,
            'approved_by'  => $this->approved_by,
            'started_at'   => $this->started_at,
            'completed_at' => $this->completed_at,
            'created_at'   => $this->created_at,
            // number of stored rows = variants with a difference
            'items_count'  => $this->whenCounted('items'),

            'summary' => $this->when($lines !== null, fn() => [
                'total_items'           => $lines->count(),
                'items_with_difference' => $lines->where('difference_qty', '!=', 0)->count(),
                'total_system_qty'      => $lines->sum('system_qty'),
                'total_difference_qty'  => $lines->sum('difference_qty'),
            ]),

            'items' => $this->when($lines !== null, fn() => $lines->map(fn($l) => [
                'variant_id'     => $l['variant']->id,
                'variant'        => new VariantResource($l['variant']),
                'system_qty'     => $l['system_qty'],
                'counted_qty'    => $l['counted_qty'],
                'difference_qty' => $l['difference_qty'],
                'note'           => $l['note'],
                'min_quantity'   => $l['min_quantity'],
                'avg_cost'       => $l['avg_cost'],
            ])->values()),
        ];
    }
}
