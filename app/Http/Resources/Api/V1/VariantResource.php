<?php

namespace App\Http\Resources\Api\V1;

use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VariantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $imageService = app(ImageUploadService::class);

        return [
            'id' => $this->id,
            'product' => $this->whenLoaded('product', function () use ($imageService) {
                return [
                    'id' => $this->product->id,
                    'name_en' => $this->product->name_en,
                    'name_kh' => $this->product->name_kh,
                    'logo' => $this->product->logo,
                    'logo_url' => $imageService->url($this->product->logo),
                    'client' => $this->product->relationLoaded('client')
                        ? [
                            'id' => $this->product->client->id,
                            'name_en' => $this->product->client->name_en,
                            'name_kh' => $this->product->client->name_kh,
                            'logo' => $this->product->client->logo,
                            'logo_url' => $imageService->url($this->product->client->logo),
                        ]
                        : null,
                ];
            }),

            'color' => $this->whenLoaded('color'),
            'size' => $this->whenLoaded('size'),
            'sku' => $this->sku,
            'barcode' => $this->barcode,
            'name_en' => $this->name_en,
            'name_kh' => $this->name_kh, 
            'image_url' => $this->image_url,
            'image' => $imageService->url($this->image_url),
            'price' => $this->price,
            'cost_price' => $this->cost_price,
            'is_active' => $this->is_active,
        ];
    }
}
