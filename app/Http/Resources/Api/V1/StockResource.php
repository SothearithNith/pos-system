<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'location_id'  => $this->location_id,
            'location'     => $this->whenLoaded('location', fn() => [
                'id' => $this->location->id,
                'name_en' => $this->location->name_en,
                'name_kh' => $this->location->name_kh,
                'code' => $this->location->code,
            ]),
            'variant_id'   => $this->variant_id,
            'variant'      => new VariantResource($this->whenLoaded('variant')),
            'quantity'     => $this->quantity,
            'min_quantity' => $this->min_quantity,
            'is_low'       => $this->quantity <= $this->min_quantity,
            'avg_cost'     => $this->avg_cost,
            'stock_value'  => round($this->quantity * (float) $this->avg_cost, 2),
            'updated_at'   => $this->updated_at,
        ];
    }
}
