<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockLocationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'        => $this->id,
            'client_id' => $this->client_id,
            'branch_id' => $this->branch_id,
            'code'      => $this->code,
            'name_en'   => $this->name_en,
            'name_kh'   => $this->name_kh,
            'is_active' => $this->is_active,

            'branch' => $this->whenLoaded('branch', fn() => $this->branch ? [
                'id'      => $this->branch->id,
                'name_en' => $this->branch->name_en,
                'name_kh' => $this->branch->name_kh,
            ] : null),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
