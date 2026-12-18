<?php

namespace App\Http\Resources\Api\V1;

use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $imageService = app(ImageUploadService::class);
        $productImage = $this->resolveImage($this->image_url, $this->image_link, $imageService);
        $type = (int) ($this->type ?? 0);

        return [
            'id' => $this->id,
            'type' => $type,
            'type_label' => match ($type) {
                1 => 'service',
                2 => 'combo',
                default => 'standard',
            },

            'client_id' => $this->client_id,
            'client' => $this->whenLoaded('client', fn() => [
                'id' => $this->client->id,
                'name_en' => $this->client->name_en,
                'name_kh' => $this->client->name_kh,
                'logo' => $this->client->logo,
                'logo_url' => $imageService->url($this->client->logo),
            ]),

            'category_id' => $this->category_id,
            'category' => $this->whenLoaded('category', fn() => [
                'id' => $this->category->id,
                'name_en' => $this->category->name_en,
                'name_kh' => $this->category->name_kh,
            ]),

            'brand_id' => $this->brand_id,
            'brand' => $this->whenLoaded('brand', fn() => [
                'id' => $this->brand->id,
                'name_en' => $this->brand->name_en,
                'name_kh' => $this->brand->name_kh,
                'logo' => $this->brand->logo,
                'logo_url' => $imageService->url($this->brand->logo),
            ]),

            'name_en' => $this->name_en,
            'name_kh' => $this->name_kh,
            'description' => $this->description,

            'image_url' => $this->image_url,
            'image_link' => $this->image_link,
            'image' => $productImage,

            'base_price' => $this->base_price,
            'is_active' => (bool) $this->is_active,

            'combo_items' => $this->whenLoaded('comboItems', fn() => $this->comboItems->map(fn($ci) => [
                'id' => $ci->id,
                'variant_id' => $ci->variant_id,
                'quantity' => $ci->quantity,
                'variant' => $ci->variant ? [
                    'id' => $ci->variant->id,
                    'sku' => $ci->variant->sku,
                    'name_en' => $ci->variant->name_en,
                    'product_name_en' => $ci->variant->product?->name_en,
                    'image' => $this->resolveImage($ci->variant->image_url, $ci->variant->image_link, $imageService)
                        ?: $this->resolveImage($ci->variant->product?->image_url, $ci->variant->product?->image_link, $imageService),
                ] : null,
            ])->values()),

            'variants' => $this->whenLoaded('variants', fn() => $this->variants->map(
                fn($v) => $this->variantData($v, $imageService, $productImage)
            )),

            'variant_groups' => $this->when(
                $request->boolean('group_variants') && $this->resource->relationLoaded('variants'),
                fn() => $this->variantGroups($imageService, $productImage)
            ),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    private function variantData($variant, ImageUploadService $imageService, ?string $fallbackImage): array
    {
        return [
            'id' => $variant->id,
            'color_id' => $variant->color_id,
            'color' => $variant->color ? [
                'id' => $variant->color->id,
                'name_en' => $variant->color->name_en,
                'name_kh' => $variant->color->name_kh,
                'code' => $variant->color->code,
            ] : null,
            'size_id' => $variant->size_id,
            'size' => $variant->size ? [
                'id' => $variant->size->id,
                'name_en' => $variant->size->name_en,
                'name_kh' => $variant->size->name_kh,
            ] : null,
            'sku' => $variant->sku,
            'barcode' => $variant->barcode,
            'name_en' => $variant->name_en,
            'name_kh' => $variant->name_kh,
            'price' => $variant->price,
            'cost_price' => $variant->cost_price,
            'is_active' => (bool) $variant->is_active,
            'image_url' => $variant->image_url,
            'image_link' => $variant->image_link,
            'image' => $this->resolveImage($variant->image_url, $variant->image_link, $imageService) ?: $fallbackImage,
        ];
    }

    private function variantGroups(ImageUploadService $imageService, ?string $fallbackImage)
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
                    ->map(fn($v) => $this->variantData($v, $imageService, $fallbackImage))
                    ->values(),
            ])
            ->values();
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
