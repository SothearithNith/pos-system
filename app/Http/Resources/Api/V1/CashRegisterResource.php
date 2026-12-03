<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CashRegisterResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'location_id' => $this->location_id,
            'location' => $this->whenLoaded('location', fn() => ['id' => $this->location->id, 'name_en' => $this->location->name_en, 'code' => $this->location->code]),
            'code' => $this->code,
            'name_en' => $this->name_en,
            'name_kh' => $this->name_kh,
            'is_active' => $this->is_active,
        ];
    }
}
