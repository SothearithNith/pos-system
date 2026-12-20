<?php

namespace App\Http\Resources\Api\V1;

use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BrandResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $imageService = app(ImageUploadService::class);

        $logoUrl = $this->logo
            ? $imageService->url($this->logo)
            : $this->logo_url;

        return [
            'id' => $this->id,

            'client' => $this->whenLoaded('client', function () use ($imageService) {
                return [
                    'id' => $this->client->id,
                    'name_en' => $this->client->name_en,
                    'name_kh' => $this->client->name_kh,
                    'logo' => $this->client->logo,
                    'logo_url' => $imageService->url($this->client->logo),
                ];
            }),

            'name_en' => $this->name_en,
            'name_kh' => $this->name_kh,

            'logo' => $this->logo,
            'logo_url' => $this->logo_url,

            // Final image URL for frontend display.
            'logo_display' => $logoUrl,

            'is_active' => $this->is_active,
        ];
    }
}
