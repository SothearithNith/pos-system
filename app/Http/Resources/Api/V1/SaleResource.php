<?php // app/Http/Resources/Api/V1/SaleResource.php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SaleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $remainingDue = max(round((float) $this->total - (float) $this->paid_amount, 2), 0);
        $rate = (float) $this->exchange_rate;
        // null for old sales saved without a real rate
        $khr = fn($usd) => $this->currency === 'USD' && $rate > 1 ? ceil(round((float) $usd * $rate, 2) / 100) * 100 : null;

        return [
            'id' => $this->id,
            'invoice_no' => $this->invoice_no,
            'location_id' => $this->location_id,
            'customer_id' => $this->customer_id,
            'customer' => $this->whenLoaded('customer', fn() => $this->customer ? [
                'id' => $this->customer->id,
                'code' => $this->customer->code,
                'name_en' => $this->customer->name_en,
                'phone' => $this->customer->phone,
            ] : null),
            'cash_shift_id' => $this->cash_shift_id,
            'currency' => $this->currency,
            'exchange_rate_id' => $this->exchange_rate_id,
            'exchange_rate' => $this->exchange_rate,
            'subtotal' => $this->subtotal,
            'discount_id' => $this->discount_id,
            'discount_source' => $this->discount_source,
            'discount_type' => $this->discount_type,
            'discount_value' => $this->discount_value,
            'discount_amount' => $this->discount_amount,
            'tax_amount' => $this->tax_amount,
            'total' => $this->total,
            'total_khr' => $khr($this->total),
            'total_base' => $this->total_base,
            'paid_amount' => $this->paid_amount,
            'remaining_due' => $remainingDue,
            'remaining_due_khr' => $khr($remainingDue),
            'change_amount' => $this->change_amount,
            'change_back' => $this->whenLoaded('payments', fn() => [
                'usd' => (float) $this->payments->sum('change_usd'),
                'khr' => (float) $this->payments->sum('change_khr'),
            ]),
            'payment_status' => $this->payment_status,
            'status' => $this->status,
            'note' => $this->note,
            'created_by' => $this->created_by,
            'sold_at' => $this->sold_at,
            'voided_by' => $this->voided_by,
            'void_reason' => $this->void_reason,
            'voided_at' => $this->voided_at,
            'items_count' => $this->whenCounted('items'),
            'items' => $this->whenLoaded('items', fn() => $this->items->map(fn($i) => [
                'id' => $i->id,
                'variant_id' => $i->variant_id,
                'sku' => $i->sku,
                'product_name_en' => $i->product_name_en,
                'product_name_kh' => $i->product_name_kh,
                'variant_name_en' => $i->variant_name_en,
                'variant_name_kh' => $i->variant_name_kh,
                'quantity' => $i->quantity,
                'unit_price' => $i->unit_price,
                'unit_cost' => $i->unit_cost,
                'discount_type' => $i->discount_type,
                'discount_value' => $i->discount_value,
                'discount_amount' => $i->discount_amount,
                'line_total' => $i->line_total,
            ])),
            'stock_movements' => StockMovementResource::collection($this->whenLoaded('movements')),
            'payments' => $this->whenLoaded('payments', fn() => $this->payments->map(fn($p) => [
                'id' => $p->id,
                'payment_method_id' => $p->payment_method_id,
                'payment_method' => $p->paymentMethod ? [
                    'code' => $p->paymentMethod->code,
                    'name_en' => $p->paymentMethod->name_en,
                    'is_cash' => $p->paymentMethod->is_cash,
                ] : null,
                'amount' => $p->amount,
                'currency' => $p->currency,
                'exchange_rate_id' => $p->exchange_rate_id,
                'exchange_rate' => $p->exchange_rate,
                'amount_base' => $p->amount_base,
                'change_amount' => $p->paymentMethod?->is_cash ? $this->change_amount : '0.00',
                'change_usd' => $p->change_usd,
                'change_khr' => $p->change_khr,
                'reference_no' => $p->reference_no,
                'paid_at' => $p->paid_at,
            ])),
        ];
    }
}
