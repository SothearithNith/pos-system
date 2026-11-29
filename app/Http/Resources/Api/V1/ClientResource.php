<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name_en' => $this->name_en,
            'name_kh' => $this->name_kh,
            'tin_no' => $this->tin_no,
            'contact' => $this->contact,
            'address' => $this->address,
            'logo' => $this->logo,
            'base_currency' => $this->base_currency,
            'expired_at' => $this->expired_at,
            'is_active' => $this->is_active,
            'created_by' => $this->whenLoaded('createdBy', function () {
                return [
                    'id' => $this->createdBy->id,
                    'name_en' => $this->createdBy->name_en,
                    'name_kh' => $this->createdBy->name_kh,
                    'username' => $this->createdBy->username,
                    'roles' => $this->createdBy->roles->map(fn($role) => [
                        'id' => $role->id,
                        'name' => $role->name,
                        'name_kh' => $role->name_kh,
                        'is_platform' => $role->is_platform,
                    ]),
                ];
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}
