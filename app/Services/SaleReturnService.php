<?php

namespace App\Services;

use App\Exceptions\StockException;
use App\Models\{CashShift, Customer, PaymentMethod, Sale, User};
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class SaleReturnService
{
    public function __construct(private StockService $stock) {}

    /** $qty = [sale_item_id => quantity]. Lowers the due first, then refunds the rest in cash. */
    public function create(Sale $sale, User $user, array $qty, string $reason): void
    {
        DB::transaction(function () use ($sale, $user, $qty, $reason) {
            $s = Sale::withoutGlobalScopes()->whereKey($sale->id)->lockForUpdate()->firstOrFail();
            if ($s->status !== 'completed') {
                throw new StockException('Only completed sales can be returned.');
            }
            $shift = CashShift::withoutGlobalScopes()->where('cashier_id', $user->id)->where('status', 'open')->first()
                ?? throw new StockException('Open a cash shift first.');

            $old = DB::table('sale_returns')->where('sale_id', $s->id)->get();
            $done = [];
            foreach ($old as $r) {
                foreach (json_decode($r->items, true) as $id => $n) {
                    $done[$id] = ($done[$id] ?? 0) + $n;
                }
            }

            $items = $s->items()->with('variant.product')->get();
            // spreads the order discount and tax over the lines
            $factor = ((float) $s->total + (float) $old->sum('amount')) / max((float) $items->sum('line_total'), 0.01);
            $amount = 0;
            $returned = [];

            foreach ($items as $i) {
                $n = (int) ($qty[$i->id] ?? 0);
                if ($n <= 0) {
                    continue;
                }
                if ($n > $i->quantity - ($done[$i->id] ?? 0)) {
                    throw new StockException("Too many returned for {$i->product_name_en}.");
                }
                $returned[$i->id] = $n;
                $amount += (float) $i->line_total / $i->quantity * $n * $factor;

                $type = (int) ($i->variant?->product?->type ?? 0);
                if ($type === 1) {
                    continue;
                }
                if ($type === 2 && ! $i->combo_choices) {
                    throw new StockException('This older combo sale has no saved items. Adjust its stock by hand.');
                }
                $parts = $type === 2
                    ? collect($i->combo_choices)->where('service', false)->all()
                    : [['variant_id' => $i->variant_id, 'quantity' => 1, 'cost' => (float) $i->unit_cost]];

                foreach ($parts as $p) {
                    // 'sale_void' so that a later void does not restock these again
                    $this->stock->move(
                        clientId: $s->client_id, locationId: $s->location_id, variantId: $p['variant_id'],
                        type: 'sale_void', qty: $p['quantity'] * $n, unitCost: $p['cost'],
                        refType: 'sales', refId: (string) $s->id, note: "Return {$s->invoice_no}", userId: $user->id,
                    );
                }
            }

            if (! $returned) {
                throw new StockException('Enter a quantity to return.');
            }

            $amount = min(round($amount, 2), (float) $s->total);
            $total = round((float) $s->total - $amount, 2);
            $refund = max(round((float) $s->paid_amount - $total, 2), 0);
            $paid = round((float) $s->paid_amount - $refund, 2);

            if ($refund > 0) {
                $method = PaymentMethod::where('is_cash', true)->first()
                    ?? throw new StockException('Set up a cash payment method first.');
                $s->payments()->forceCreate([
                    'cash_shift_id' => $shift->id, 'payment_method_id' => $method->id,
                    'amount' => -$refund, 'amount_base' => -$refund, 'currency' => 'USD',
                    ...Money::snapshot($s->client_id),
                    'reference_no' => 'Refund', 'created_by' => $user->id, 'paid_at' => now(),
                ]);
            }

            $s->forceFill([
                'total' => $total,
                'total_base' => $total,
                'paid_amount' => $paid,
                'payment_status' => $paid >= $total ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid'),
            ])->save();

            if ($s->customer_id) {
                Customer::withoutGlobalScopes()->whereKey($s->customer_id)->decrement('total_spent', $amount);
            }

            DB::table('sale_returns')->insert([
                'client_id' => $s->client_id, 'sale_id' => $s->id, 'amount' => $amount, 'refund' => $refund,
                'reason' => $reason, 'items' => json_encode($returned), 'created_by' => $user->id,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        });
    }
}
