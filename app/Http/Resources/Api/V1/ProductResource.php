<?php

namespace App\Http\Resources\Api\V1;

use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $imageService = app(ImageUploadService::class);

        return [
            'id' => $this->id,

            // Client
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

            // Category
            'category_id' => $this->category_id,
            'category' => $this->whenLoaded('category', function () {
                return [
                    'id' => $this->category->id,
                    'name_en' => $this->category->name_en,
                    'name_kh' => $this->category->name_kh,
                ];
            }),

            // Brand
            'brand_id' => $this->brand_id,
            'brand' => $this->whenLoaded('brand', function () use ($imageService) {
                return [
                    'id' => $this->brand->id,
                    'name_en' => $this->brand->name_en,
                    'name_kh' => $this->brand->name_kh,
                    'logo' => $this->brand->logo,
                    'logo_url' => $imageService->url($this->brand->logo),
                ];
            }),

            // Product Information
            'name_en' => $this->name_en,
            'name_kh' => $this->name_kh,
            'description' => $this->description,

            // Product Image
            'image_url' => $this->image_url,
            'image' => $imageService->url($this->image_url),

            // Pricing
            'base_price' => $this->base_price,
            'is_active' => $this->is_active,

            // Variants
            'variants' => $this->whenLoaded('variants', function () use ($imageService) {
                return $this->variants->map(fn($v) => $this->variantData($v, $imageService));
            }),

            // Same variants grouped by name: add ?group_variants=1
            'variant_groups' => $this->when(
                $request->boolean('group_variants') && $this->resource->relationLoaded('variants'),
                fn() => $this->variantGroups($imageService)
            ),

            // Timestamps
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    private function variantData($variant, ImageUploadService $imageService): array
    {
        return [
            'id' => $variant->id,

            // Color
            'color_id' => $variant->color_id,
            'color' => $variant->color ? [
                'id' => $variant->color->id,
                'name_en' => $variant->color->name_en,
                'name_kh' => $variant->color->name_kh,
                'code' => $variant->color->code,
            ] : null,

            // Size
            'size_id' => $variant->size_id,
            'size' => $variant->size ? [
                'id' => $variant->size->id,
                'name_en' => $variant->size->name_en,
                'name_kh' => $variant->size->name_kh,
            ] : null,

            // Variant Information
            'sku' => $variant->sku,
            'barcode' => $variant->barcode,
            'name_en' => $variant->name_en,
            'name_kh' => $variant->name_kh,

            // Pricing
            'price' => $variant->price,
            'cost_price' => $variant->cost_price,

            'is_active' => $variant->is_active,

            // Variant Image
            'image_url' => $variant->image_url,
            'image' => $imageService->url($variant->image_url),
        ];
    }

    private function variantGroups(ImageUploadService $imageService)
    {
        return $this->variants
            ->groupBy(fn($v) => mb_strtolower(trim($v->name_en)))
            ->sortKeys(SORT_NATURAL)
            ->map(fn($items) => [
                'name_en' => $items->first()->name_en,
                'name_kh' => $items->first()->name_kh,
                'count' => $items->count(),
                'active_count' => $items->where('is_active', true)->count(),
                'min_price' => $items->min('price'),
                'max_price' => $items->max('price'),
                'variants' => $items->sortBy([['color_id', 'asc'], ['size_id', 'asc']])
                    ->map(fn($v) => $this->variantData($v, $imageService))
                    ->values(),
            ])
            ->values();
    }
}
