<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockTransferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $loc = fn($l) => ['id' => $l->id, 'name_en' => $l->name_en, 'name_kh' => $l->name_kh, 'code' => $l->code];

        return [
            'id'               => $this->id,
            'transfer_no'      => $this->transfer_no,
            'from_location_id' => $this->from_location_id,
            'from_location'    => $this->whenLoaded('fromLocation', fn() => $loc($this->fromLocation)),
            'to_location_id'   => $this->to_location_id,
            'to_location'      => $this->whenLoaded('toLocation', fn() => $loc($this->toLocation)),
            'status'           => $this->status,
            'note'             => $this->note,
            'created_by'       => $this->created_by,
            'received_by'      => $this->received_by,
            'received_at'      => $this->received_at,
            'created_at'       => $this->created_at,
            'items_count'      => $this->whenCounted('items'),
            'items'            => $this->whenLoaded('items', fn() => $this->items->map(fn($i) => [
                'id'         => $i->id,
                'variant_id' => $i->variant_id,
                'variant'    => new VariantResource($i->variant),
                'quantity'   => $i->quantity,
            ])),
        ];
    }
}
