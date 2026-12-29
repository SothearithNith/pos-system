<?php

namespace App\Services;

use App\Exceptions\StockException;
use App\Models\Purchase;
use Illuminate\Support\Facades\DB;

class PurchaseService
{
    public function __construct(private StockService $stock) {}

    /** @return array{0: array, 1: array} [lines, header totals] */
    public function calculate(array $items, float $discount, float $tax, float $rate): array
    {
        $lines = [];
        $subtotal = 0.0;

        foreach ($items as $i) {
            $gross = $i['quantity'] * (float) $i['unit_cost'];
            $lineDiscount = (float) ($i['discount_amount'] ?? 0);

            if ($lineDiscount > $gross) {
                throw new StockException('Item discount cannot be more than the item amount.');
            }

            $line = round($gross - $lineDiscount, 2);
            $subtotal += $line;

            $lines[] = [
                'variant_id' => $i['variant_id'],
                'quantity' => $i['quantity'],
                'unit_cost' => $i['unit_cost'],
                'discount_amount' => $lineDiscount,
                'line_total' => $line,
            ];
        }

        if ($discount > $subtotal) {
            throw new StockException('Discount cannot be more than the subtotal.');
        }

        $total = round($subtotal - $discount + $tax, 2);

        return [$lines, [
            'subtotal' => round($subtotal, 2),
            'discount_amount' => $discount,
            'tax_amount' => $tax,
            'total' => $total,
            'total_base' => round($total * $rate, 2),
        ]];
    }

    /** draft -> ordered */
    public function order(Purchase $purchase): Purchase
    {
        return DB::transaction(function () use ($purchase) {
            $p = $this->lock($purchase);

            if ($p->status !== 'draft') {
                throw new StockException('Only draft purchases can be ordered.');
            }
            if (! $p->items()->exists()) {
                throw new StockException('A purchase needs at least one item.');
            }

            $p->update(['status' => 'ordered', 'ordered_at' => now()]);

            return $p;
        });
    }

    /** ordered/partial -> partial/received. STOCK COMES IN HERE. */
    public function receive(Purchase $purchase, ?array $lines, int $userId): Purchase
    {
        return DB::transaction(function () use ($purchase, $lines, $userId) {
            $p = $this->lock($purchase);

            if (! in_array($p->status, ['ordered', 'partial'])) {
                throw new StockException('Only ordered or partially received purchases can be received.');
            }

            $items = $p->items()->lockForUpdate()->get()->keyBy('id');

            // no lines sent = receive everything still open
            $todo = $lines ?? $items->map(fn($i) => [
                'item_id' => $i->id,
                'quantity' => $i->quantity - $i->received_qty,
            ])->values()->all();

            // same lock order every time (no deadlocks)
            $todo = collect($todo)->sortBy(fn($l) => $items->get($l['item_id'])?->variant_id ?? '')->values();

            $received = 0;

            foreach ($todo as $l) {
                $item = $items->get($l['item_id'])
                    ?? throw new StockException("Item {$l['item_id']} is not part of this purchase.");

                $qty = (int) $l['quantity'];
                if ($qty <= 0) {
                    continue;
                }
                if ($item->received_qty + $qty > $item->quantity) {
                    throw new StockException("Cannot receive more than ordered (ordered: {$item->quantity}, already received: {$item->received_qty}).");
                }

                // unit cost after line discount, converted to the client's base currency
                $unitBase = round(((float) $item->line_total / $item->quantity) * (float) $p->exchange_rate, 2);

                $this->stock->move(
                    clientId: $p->client_id,
                    locationId: $p->location_id,
                    variantId: $item->variant_id,
                    type: 'purchase',
                    qty: $qty,
                    unitCost: $unitBase,
                    refType: 'purchases',
                    refId: (string) $p->id,
                    note: "Purchase {$p->purchase_no}",
                    userId: $userId,
                    supplierId: $p->supplier_id,
                );

                $item->increment('received_qty', $qty);
                $received += $qty;
            }

            if ($received === 0) {
                throw new StockException('Nothing to receive.');
            }

            $complete = $p->items()->whereColumn('received_qty', '<', 'quantity')->doesntExist();

            $p->update($complete
                ? ['status' => 'received', 'received_at' => now(), 'received_by' => $userId]
                : ['status' => 'partial', 'received_by' => $userId]);

            return $p;
        });
    }

    /** Pay the supplier (several payments allowed) */
    public function pay(Purchase $purchase, array $data, int $userId): Purchase
    {
        return DB::transaction(function () use ($purchase, $data, $userId) {
            $p = $this->lock($purchase);

            if (! in_array($p->status, ['ordered', 'partial', 'received'])) {
                throw new StockException('Payments can only be added to ordered or received purchases.');
            }

            $purchaseRate = (float) $p->exchange_rate;
            $currency     = $data['currency'] ?? $p->currency;
            $payRate      = $currency === $p->currency ? $purchaseRate : (float) ($data['exchange_rate'] ?? 0);

            if ($payRate <= 0) {
                throw new StockException("Exchange rate is required for {$currency} payments.");
            }

            // amount_base = the payment converted into the PURCHASE currency
            $amountBase = round($data['amount'] * $payRate / $purchaseRate, 2);
            $remaining  = round((float) $p->total - (float) $p->paid_amount, 2);

            // Cash is rounded (100 riel or 1 cent), so allow that much across currencies.
            $tolerance = $currency === $p->currency
                ? 0.005
                : max(0.005, ($currency === 'KHR' ? 100 : 0.01) * $payRate / $purchaseRate);

            if ($amountBase > $remaining + $tolerance) {
                throw new StockException("Payment is more than the amount due ({$remaining} {$p->currency}).");
            }

            if (abs($remaining - $amountBase) <= $tolerance) {
                $amountBase = $remaining;
            }

            $p->payments()->forceCreate([
                'payment_method_id' => $data['payment_method_id'],
                'amount' => $data['amount'],
                'currency' => $currency,
                'exchange_rate' => $payRate,
                'usd_to_khr' => $data['khr_rate'] ?? null,
                'exchange_rate_id' => $data['exchange_rate_id'] ?? null,
                'amount_base' => $amountBase,
                'reference_no' => $data['reference_no'] ?? null,
                'created_by' => $userId,
                'paid_at' => $data['paid_at'] ?? now(),
            ]);

            $paid = round((float) $p->paid_amount + $amountBase, 2);

            // forceFill: save these even if they are missing from Purchase::$fillable
            $p->forceFill([
                'paid_amount'    => $paid,
                'payment_status' => $paid >= (float) $p->total ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid'),
            ])->save();

            return $p;
        });
    }

    /** draft/ordered -> cancelled (nothing received, nothing paid) */
    public function cancel(Purchase $purchase): Purchase
    {
        return DB::transaction(function () use ($purchase) {
            $p = $this->lock($purchase);

            if (! in_array($p->status, ['draft', 'ordered'])) {
                throw new StockException('Only draft or ordered purchases can be cancelled.');
            }
            if ((float) $p->paid_amount > 0) {
                throw new StockException('A purchase with payments cannot be cancelled.');
            }

            $p->update(['status' => 'cancelled']);

            return $p;
        });
    }

    private function lock(Purchase $purchase): Purchase
    {
        return Purchase::withoutGlobalScopes()->whereKey($purchase->id)->lockForUpdate()->first();
    }
}
