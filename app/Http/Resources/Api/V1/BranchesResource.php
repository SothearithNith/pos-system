<?php

namespace App\Http\Resources\Api\V1;

use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BranchesResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $imageService = app(ImageUploadService::class);

        return [
            'id' => $this->id,
            'name_en' => $this->name_en,
            'name_kh' => $this->name_kh,
            'abbreviation' => $this->abbreviation,
            'logo' => $this->logo,                           // raw path (useful for edit forms)
            'logo_url' => $imageService->url($this->logo),   // full clickable URL
            'phone' => $this->phone,
            'address' => $this->address,
            'is_active' => $this->is_active,
            'client_id' => $this->whenLoaded('client', function () use ($imageService) {
                return [
                    'id' => $this->client->id,
                    'name_en' => $this->client->name_en,
                    'name_kh' => $this->client->name_kh,
                    'logo' => $this->client->logo,
                    'logo_url' => $imageService->url($this->client->logo),
                ];
            }),
            'stock_locations' => $this->whenLoaded('stockLocations', function () {
                return $this->stockLocations->map(fn($location) => [
                    'id' => $location->id,
                    'name_en' => $location->name_en,
                    'name_kh' => $location->name_kh,
                    'code' => $location->code,
                    'is_default' => $location->is_default,
                    'is_active'  => $location->is_active,
                ]);
            }),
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
        ];
    }
}
