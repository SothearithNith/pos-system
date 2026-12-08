<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ColorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_id' => $this->client_id,
            'is_default' => $this->client_id === null,
            'name_kh' => $this->name_kh,
            'name_en' => $this->name_en,
            'code' => $this->code,
            'is_active' => $this->is_active,

            'client' => $this->whenLoaded('client', fn() => $this->client ? [
                'id' => $this->client->id,
                'name_en' => $this->client->name_en,
                'name_kh' => $this->client->name_kh,
            ] : null),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
