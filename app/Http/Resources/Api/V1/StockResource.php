<?php

namespace App\Http\Resources\Api\V1;

use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $variant = $this->relationLoaded('variant') ? $this->variant : null;
        $product = $variant?->relationLoaded('product') ? $variant->product : null;
        $quantity = $this->quantity;

        return [
            'id' => $this->id,
            'location_id' => $this->location_id,
            'location' => $this->whenLoaded('location', fn() => [
                'id' => $this->location->id,
                'name_en' => $this->location->name_en,
                'name_kh' => $this->location->name_kh,
                'code' => $this->location->code,
            ]),
            'variant_id' => $this->variant_id,
            'variant' => new VariantResource($this->whenLoaded('variant')),
            'product_id' => $variant?->product_id,
            'product' => $product ? [
                'id' => $product->id,
                'name_en' => $product->name_en,
                'name_kh' => $product->name_kh,
                'image_url' => $this->url($product->image_url),
            ] : null,
            'image_url' => $this->url($variant?->image_url ?: $product?->image_url),

            'quantity' => $quantity,
            'min_quantity' => $this->min_quantity,
            'is_low' => $quantity <= $this->min_quantity,
            'level' => $quantity <= 0 ? 'out' : ($quantity <= $this->min_quantity ? 'low' : 'ok'),
            'avg_cost' => $this->avg_cost,
            'stock_value' => round($quantity * (float) $this->avg_cost, 2),
            'updated_at' => $this->updated_at,
        ];
    }

    private function url(?string $path): ?string
    {
        return $path ? app(ImageUploadService::class)->url($path) : null;
    }
}
