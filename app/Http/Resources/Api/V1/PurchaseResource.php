<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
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
            'items' => $this->whenLoaded('items', fn() => $this->items->map(fn($i) => [
                'id' => $i->id,
                'variant_id' => $i->variant_id,
                'variant' => new VariantResource($i->variant),
                'quantity' => $i->quantity,
                'received_qty' => $i->received_qty,
                'remaining_qty' => $i->quantity - $i->received_qty,
                'unit_cost' => $i->unit_cost,
                'discount_amount' => $i->discount_amount,
                'line_total' => $i->line_total,
            ])),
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
}
