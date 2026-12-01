<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SupplierResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'client_id'      => $this->client_id,
            'code'           => $this->code,
            'name_en'        => $this->name_en,
            'name_kh'        => $this->name_kh,
            'contact_person' => $this->contact_person,
            'phone'          => $this->phone,
            'email'          => $this->email,
            'address'        => $this->address,
            'tin_no'         => $this->tin_no,
            'note'           => $this->note,
            'is_active'      => (bool) $this->is_active,

            'client' => $this->whenLoaded('client', fn() => $this->client ? [
                'id'      => $this->client->id,
                'name_en' => $this->client->name_en,
                'name_kh' => $this->client->name_kh,
            ] : null),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
