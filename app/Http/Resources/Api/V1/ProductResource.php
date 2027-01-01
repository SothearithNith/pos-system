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
        $images = app(ImageUploadService::class);
        $productImage = $this->image($this->image_url, $this->image_link);
        $type = (int) ($this->type ?? 0);
        $named = fn ($m) => $m ? ['id' => $m->id, 'name_en' => $m->name_en, 'name_kh' => $m->name_kh] : null;

        return [
            'id' => $this->id,
            'type' => $type,
            'type_label' => [1 => 'service', 2 => 'combo'][$type] ?? 'standard',
            'client_id' => $this->client_id,
            'client' => $this->whenLoaded('client', fn () => $named($this->client) + [
                'logo' => $this->client->logo,
                'logo_url' => $images->url($this->client->logo),
            ]),
            'unit_id' => $this->unit_id,
            'has_serial' => (bool) $this->has_serial,
            'category_id' => $this->category_id,
            'category' => $this->whenLoaded('category', fn () => $named($this->category)),
            'brand_id' => $this->brand_id,
            'brand' => $this->whenLoaded('brand', fn () => $named($this->brand) + [
                'logo' => $this->brand->logo,
                'logo_url' => $images->url($this->brand->logo),
            ]),
            'name_en' => $this->name_en,
            'name_kh' => $this->name_kh,
            'description' => $this->description,
            'image_url' => $this->image_url,
            'image_link' => $this->image_link,
            'image' => $productImage,
            'base_price' => $this->base_price,
            'is_active' => (bool) $this->is_active,

            // one entry per line of the set, ready for a selling screen
            'combo_lines' => $this->whenLoaded('comboItems', fn () => $this->comboItems
                ->filter(fn ($ci) => $ci->variant)
                ->sortBy('id')
                ->groupBy(fn ($ci) => $ci->group_no ?? 'v' . $ci->variant_id)
                ->map(function ($rows) {
                    $first = $rows->first();

                    return [
                        'group_no' => $first->group_no,
                        'group_name' => $first->group_name,
                        'quantity' => (int) $first->quantity,
                        'is_choice' => $first->group_no !== null,
                        'options' => $rows->values()->map(fn ($ci) => [
                            'variant_id' => $ci->variant_id,
                            'sku' => $ci->variant->sku,
                            'label' => collect([$ci->variant->product?->name_en, $ci->variant->color?->name_en, $ci->variant->size?->name_en])->filter()->implode(' / '),
                            'price' => $ci->variant->price,
                            'extra' => round(max(0, (float) $ci->variant->price - (float) $first->variant->price), 2),
                            'image' => $this->image($ci->variant->image_url, $ci->variant->image_link)
                                ?: $this->image($ci->variant->product?->image_url, $ci->variant->product?->image_link),
                        ]),
                    ];
                })->values()),

            // kept for existing apps
            'combo_items' => $this->whenLoaded('comboItems', fn () => $this->comboItems->map(fn ($ci) => [
                'id' => $ci->id,
                'variant_id' => $ci->variant_id,
                'quantity' => $ci->quantity,
                'group_no' => $ci->group_no,
                'group_name' => $ci->group_name,
                'variant' => $ci->variant ? [
                    'id' => $ci->variant->id,
                    'sku' => $ci->variant->sku,
                    'name_en' => $ci->variant->name_en,
                    'product_name_en' => $ci->variant->product?->name_en,
                    'price' => $ci->variant->price,
                    'image' => $this->image($ci->variant->image_url, $ci->variant->image_link)
                        ?: $this->image($ci->variant->product?->image_url, $ci->variant->product?->image_link),
                ] : null,
            ])->values()),

            'variants' => $this->whenLoaded('variants', fn () => $this->variants->map(
                fn ($v) => $this->variantData($v, $productImage)
            )),

            'variant_groups' => $this->when(
                $request->boolean('group_variants') && $this->resource->relationLoaded('variants'),
                fn () => $this->variants
                    ->groupBy(fn ($v) => mb_strtolower(trim($v->name_en)))
                    ->sortKeys(SORT_NATURAL)
                    ->map(fn ($items) => [
                        'name_en' => $items->first()->name_en,
                        'name_kh' => $items->first()->name_kh,
                        'count' => $items->count(),
                        'active_count' => $items->where('is_active', true)->count(),
                        'min_price' => $items->min('price'),
                        'max_price' => $items->max('price'),
                        'variants' => $items->sortBy([['color_id', 'asc'], ['size_id', 'asc']])
                            ->map(fn ($v) => $this->variantData($v, $productImage))->values(),
                    ])->values()
            ),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    private function variantData($v, ?string $fallback): array
    {
        $named = fn ($m) => $m ? ['id' => $m->id, 'name_en' => $m->name_en, 'name_kh' => $m->name_kh] : null;

        return [
            'id' => $v->id,
            'color_id' => $v->color_id,
            'color' => $v->color ? $named($v->color) + ['code' => $v->color->code] : null,
            'size_id' => $v->size_id,
            'size' => $named($v->size),
            'sku' => $v->sku,
            'barcode' => $v->barcode,
            'name_en' => $v->name_en,
            'name_kh' => $v->name_kh,
            'price' => $v->price,
            'cost_price' => $v->cost_price,
            'is_active' => (bool) $v->is_active,
            'image_url' => $v->image_url,
            'image_link' => $v->image_link,
            'image' => $this->image($v->image_url, $v->image_link) ?: $fallback,
        ];
    }

    private function image(?string $path, ?string $link): ?string
    {
        if ($path) {
            return Str::startsWith($path, ['http://', 'https://']) ? $path : app(ImageUploadService::class)->url($path);
        }

        return $link ?: null;
    }
}
