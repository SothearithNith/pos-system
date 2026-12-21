<?php

namespace App\Http\Resources\Api\V1;

use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class StockAdjustmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'adjustment_no' => $this->adjustment_no,
            'location_id' => $this->location_id,
            'location' => $this->whenLoaded('location', fn() => [
                'id' => $this->location->id,
                'name_en' => $this->location->name_en,
                'code' => $this->location->code,
            ]),
            'stock_check_id' => $this->stock_check_id,
            'reason' => $this->reason,
            'status' => $this->status,
            'note' => $this->note,
            'created_by' => $this->created_by,
            'approved_by' => $this->approved_by,
            'approved_at' => $this->approved_at,
            'created_at' => $this->created_at,
            'items_count' => $this->whenCounted('items'),
            'summary' => $this->whenLoaded('items', fn() => [
                'added_qty' => (int) $this->items->where('difference_qty', '>', 0)->sum('difference_qty'),
                'removed_qty' => (int) $this->items->where('difference_qty', '<', 0)->sum('difference_qty'),
                'net_qty' => (int) $this->items->sum('difference_qty'),
                'value_change' => round($this->items->sum(fn($i) => $i->difference_qty * (float) $i->unit_cost), 2),
            ]),
            'items' => $this->whenLoaded('items', fn() => $this->items->map(fn($i) => [
                'id' => $i->id,
                'variant_id' => $i->variant_id,
                'name_en' => $i->variant?->product?->name_en,
                'sku' => $i->variant?->sku,
                'color' => $i->variant?->color?->name_en,
                'color_code' => $i->variant?->color?->code,
                'size' => $i->variant?->size?->name_en,
                'image' => $this->imageUrl($i->variant) ?? $this->imageUrl($i->variant?->product),
                'variant' => new VariantResource($i->variant),
                'qty_before' => $i->qty_before,
                'qty_after' => $i->qty_after,
                'difference_qty' => $i->difference_qty,
                'unit_cost' => $i->unit_cost,
                'note' => $i->note,
            ])),
        ];
    }

    /** image_url = stored path, image_link = external URL */
    private function imageUrl($model): ?string
    {
        if (! $model) {
            return null;
        }

        $path = trim((string) $model->getRawOriginal('image_url'));

        if ($path !== '') {
            return str_starts_with($path, 'http')
                ? $path
                : (app(ImageUploadService::class)->url($path) ?: Storage::url($path));
        }

        return trim((string) $model->getRawOriginal('image_link')) ?: null;
    }
}
