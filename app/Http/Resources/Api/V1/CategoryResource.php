<?php

namespace App\Http\Resources\Api\V1;

use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $imageService = app(ImageUploadService::class);

        return [
            'id' => $this->id,

            'client_id' => $this->client_id,

            'client' => $this->whenLoaded('client', function () use ($imageService) {
                return [
                    'id' => $this->client->id,
                    'name_en' => $this->client->name_en,
                    'name_kh' => $this->client->name_kh,
                    'logo' => $this->client->logo,
                    'logo_url' => $imageService->url($this->client->logo),
                ];
            }),

            'parent_id' => $this->parent_id,

            'name_en' => $this->name_en,
            'name_kh' => $this->name_kh,

            'is_active' => $this->is_active,

            'parent' => new CategoryResource(
                $this->whenLoaded('parent')
            ),

            'children' => CategoryResource::collection(
                $this->whenLoaded('children')
            ),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
