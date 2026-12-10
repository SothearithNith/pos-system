<?php

namespace App\Http\Resources\Api\V1;

use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_id' => $this->client_id,
            'payment_status' => $this->payment_status ?? 'unpaid',   // replaces the existing line; web shows null as unpaid
            // buttons the app should show (same rules as the web list)
            'actions' => $this->actions($request),
            'purchase_no' => $this->purchase_no,
            'supplier_invoice_no' => $this->supplier_invoice_no,
            'supplier_id' => $this->supplier_id,
            'supplier' => $this->whenLoaded('supplier', fn() => [
                'id' => $this->supplier->id,
                'code' => $this->supplier->code,
                'name_en' => $this->supplier->name_en,
                'name_kh' => $this->supplier->name_kh,
            ]),
            'location_id' => $this->location_id,
            'location' => $this->whenLoaded('location', fn() => [
                'id' => $this->location->id,
                'name_en' => $this->location->name_en,
                'code' => $this->location->code,
            ]),
            'currency' => $this->currency,
            'exchange_rate' => $this->exchange_rate,
            'subtotal' => $this->subtotal,
            'discount_amount' => $this->discount_amount,
            'tax_amount' => $this->tax_amount,
            'total' => $this->total,
            'total_base' => $this->total_base,
            'paid_amount' => $this->paid_amount,
            'balance' => round((float) $this->total - (float) $this->paid_amount, 2),
            'payment_status' => $this->payment_status,
            'status' => $this->status,
            'note' => $this->note,
            'ordered_at' => $this->ordered_at,
            'received_at' => $this->received_at,
            'created_by' => $this->created_by,
            'received_by' => $this->received_by,
            'created_at' => $this->created_at,
            'items_count' => $this->whenCounted('items'),

            // receiving / payment progress (the bars of the web list)
            'ordered_qty' => $this->when($this->has('ordered_qty'), fn() => (int) $this->ordered_qty),
            'received_total' => $this->when($this->has('received_total'), fn() => (int) $this->received_total),
            'receiving_percent' => $this->when($this->has('ordered_qty'), fn() => $this->percent($this->received_total, $this->ordered_qty)),
            'payment_percent' => $this->percent($this->paid_amount, $this->total),

            // first items (like the thumbnails in the web list)
            'preview' => $this->whenLoaded('items', fn() => $this->items->take(3)->map(fn($i) => [
                'variant_id' => $i->variant_id,
                'name_en' => $i->variant?->name_en,
                'image_url' => $this->imageOf($i),
            ])->values()),

            // flat lines (what you send back when editing)
            'items' => $this->whenLoaded('items', fn() => $this->items->map(fn($i) => $this->line($i))),

            // the same lines grouped by product, like the web page: product -> its variants
            'groups' => $this->whenLoaded('items', fn() => $this->items
                ->groupBy(fn($i) => (string) ($i->variant?->product_id ?? ''))
                ->map(function ($rows) {
                    $product = $rows->first()->variant?->product;

                    return [
                        'product' => [
                            'id' => $product?->id,
                            'name_en' => $product?->name_en,
                            'name_kh' => $product?->name_kh,
                            'image_url' => $this->url($product?->image_url),
                        ],
                        'variants_count' => $rows->count(),
                        'quantity' => $rows->sum('quantity'),
                        'received_qty' => $rows->sum('received_qty'),
                        'amount' => round((float) $rows->sum(fn($i) => (float) $i->line_total), 2),
                        'items' => $rows->map(fn($i) => $this->line($i))->values(),
                    ];
                })->values()),

            'stock_movements' => StockMovementResource::collection($this->whenLoaded('movements')),
            'payments' => $this->whenLoaded('payments', fn() => $this->payments->map(fn($p) => [
                'id' => $p->id,
                'payment_method_id' => $p->payment_method_id,
                'payment_method' => $p->paymentMethod ? ['id' => $p->paymentMethod->id, 'code' => $p->paymentMethod->code, 'name_en' => $p->paymentMethod->name_en] : null,
                'amount' => $p->amount,
                'currency' => $p->currency,
                'exchange_rate' => $p->exchange_rate,
                'amount_base' => $p->amount_base,
                'reference_no' => $p->reference_no,
                'paid_at' => $p->paid_at,
            ])),
        ];
    }

    private function has(string $attribute): bool
    {
        return array_key_exists($attribute, $this->resource->getAttributes());
    }

    private function percent($part, $whole): int|float
    {
        return (float) $whole > 0 ? min(100, round(((float) $part / (float) $whole) * 100)) : 0;
    }

    private function line($i): array
    {
        return [
            'id' => $i->id,
            'variant_id' => $i->variant_id,
            'product_id' => $i->variant?->product_id,
            'variant' => new VariantResource($i->variant),
            'image_url' => $this->imageOf($i),
            'quantity' => $i->quantity,
            'received_qty' => $i->received_qty,
            'remaining_qty' => $i->quantity - $i->received_qty,
            'unit_cost' => $i->unit_cost,
            'discount_amount' => $i->discount_amount,
            'line_total' => $i->line_total,
        ];
    }

    /** variant image, falling back to the product image */
    private function imageOf($item): ?string
    {
        return $this->url($item->variant?->image_url ?? $item->variant?->product?->image_url);
    }

    private function url(?string $path): ?string
    {
        return $path ? app(ImageUploadService::class)->url($path) : null;
    }
    private function actions(Request $request): array
    {
        $list = ['view'];

        if (! $request->user()?->client_id) {
            return $list; // platform user: view only
        }

        $s = $this->status;

        if ($s === 'draft') {
            array_push($list, 'edit', 'order');
        }
        if (in_array($s, ['ordered', 'partial'])) {
            $list[] = 'receive';
        }
        if (in_array($s, ['ordered', 'partial', 'received']) && $this->payment_status !== 'paid') {
            $list[] = 'pay';
        }
        if (in_array($s, ['draft', 'ordered']) && (float) $this->paid_amount == 0) {
            $list[] = 'cancel';
        }
        if (in_array($s, ['draft', 'cancelled'])) {
            $list[] = 'delete';
        }

        return $list;
    }
}
