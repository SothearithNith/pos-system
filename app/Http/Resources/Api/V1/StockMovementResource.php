<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockMovementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'location_id'    => $this->location_id,
            'location'       => $this->whenLoaded('location', fn() => [
                'id' => $this->location->id,
                'name_en' => $this->location->name_en,
                'code' => $this->location->code,
            ]),
            'variant_id'     => $this->variant_id,
            'variant'        => new VariantResource($this->whenLoaded('variant')),
            'type'           => $this->type,
            'quantity'       => $this->quantity,
            'balance_after'  => $this->balance_after,
            'unit_cost'      => $this->unit_cost,
            'supplier_id' => $this->supplier_id,
            'supplier'    => $this->whenLoaded('supplier', fn() => $this->supplier ? [
                'id'      => $this->supplier->id,
                'code'    => $this->supplier->code,
                'name_en' => $this->supplier->name_en,
                'name_kh' => $this->supplier->name_kh,
            ] : null),
            'reference_type' => $this->reference_type,
            'reference_id'   => $this->reference_id,
            'note'           => $this->note,
            'created_by'     => $this->created_by,
            'created_at'     => $this->created_at,
        ];
    }
}
