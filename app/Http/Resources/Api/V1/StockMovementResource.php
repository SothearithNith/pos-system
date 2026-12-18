<?php

namespace App\Http\Resources\Api\V1;

use App\Http\Controllers\Api\V1\StockMovementController;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockMovementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isOut = (float) $this->quantity < 0
            || in_array($this->type, StockMovementController::OUT_TYPES, true);

        return [
            'id' => $this->id,
            'location_id' => $this->location_id,
            'location' => $this->whenLoaded('location', fn() => [
                'id' => $this->location->id,
                'name_en' => $this->location->name_en,
                'name_kh' => $this->location->name_kh,
                'code' => $this->location->code,
            ]),
            'variant_id' => $this->variant_id,
            'product_id' => $this->relationLoaded('variant') ? $this->variant?->product_id : null,
            'variant' => new VariantResource($this->whenLoaded('variant')),
            'type' => $this->type,
            'direction' => $isOut ? 'out' : 'in',
            'quantity' => $this->quantity,
            'balance_after' => $this->balance_after,
            'unit_cost' => $this->unit_cost,
            'value' => $this->unit_cost !== null
                ? round(abs((float) $this->quantity) * (float) $this->unit_cost, 2)
                : null,
            'supplier_id' => $this->supplier_id,
            'supplier' => $this->whenLoaded('supplier', fn() => $this->supplier ? [
                'id' => $this->supplier->id,
                'code' => $this->supplier->code,
                'name_en' => $this->supplier->name_en,
                'name_kh' => $this->supplier->name_kh,
            ] : null),
            'reference_type' => $this->reference_type,
            'reference_id' => $this->reference_id,
            'reference_label' => $this->reference_label ?? null,
            'note' => $this->note,
            'created_by' => $this->created_by,
            'created_at' => $this->created_at,
        ];
    }
}
