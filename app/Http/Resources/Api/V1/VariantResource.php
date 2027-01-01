<?php

namespace App\Http\Resources\Api\V1;

use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class VariantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $imageService = app(ImageUploadService::class);
        $product = $this->relationLoaded('product') ? $this->product : null;

        $productImage = $this->resolveImage($product?->image_url, $product?->image_link, $imageService);
        $variantImage = $this->resolveImage($this->image_url, $this->image_link, $imageService) ?: $productImage;

        return [
            'id' => $this->id,
            'product' => $this->whenLoaded('product', function () use ($imageService, $productImage) {
                return [
                    'id' => $this->product->id,
                    'name_en' => $this->product->name_en,
                    'name_kh' => $this->product->name_kh,
                    'image_url' => $productImage,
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
            'image_link' => $this->image_link,
            'image' => $variantImage,
            'price' => $this->price,
            'cost_price' => $this->cost_price,
            'is_active' => $this->is_active,
            'has_serial' => (bool) $this->product->has_serial,
        ];
    }

    private function resolveImage(?string $filePath, ?string $externalLink, ImageUploadService $imageService): ?string
    {
        if ($filePath) {
            return Str::startsWith($filePath, ['http://', 'https://'])
                ? $filePath
                : $imageService->url($filePath);
        }

        return $externalLink ?: null;
    }
}
