<?php

namespace App\Services;

use App\Exceptions\StockException;
use App\Models\CashShift;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Discount;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Stock;
use App\Models\User;
use App\Models\Variant;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class SaleService
{
    public function __construct(private StockService $stock) {}

    public function create(User $user, array $data): Sale
    {
        return DB::transaction(function () use ($user, $data) {
            $shift = $this->openShift($user);
            $locationId = $shift->register->location_id;
            $this->assertUsd($data['currency'] ?? 'USD');
            // from the server, never from the browser/API
            $snapshot = Money::snapshot($user->client_id);

            $customer = $this->resolveCustomer($user, $data);

            $lines = $this->buildLines($locationId, $data['items']);
            $subtotal = round(collect($lines)->sum('line_total'), 2);

            [$discountId, $source, $type, $value, $amount] = $this->orderDiscount($data, $customer, $subtotal, $lines);

            $tax = $this->tax((int) $user->client_id, $data, round(max(0, $subtotal - $amount), 2));
            $total = $tax['total'];
            $hold = (bool) ($data['hold'] ?? false);

            $sale = Sale::create([
                'client_id' => $user->client_id,
                'location_id' => $locationId,
                'customer_id' => $customer?->id,
                'cash_shift_id' => $shift->id,
                'invoice_no' => CodeGenerator::generate(
                    clientId: (int) $user->client_id,
                    type: 'invoice',
                    prefix: 'INV',
                ),
                'currency' => 'USD',
                'exchange_rate' => $snapshot['exchange_rate'],
                'subtotal' => $subtotal,
                'discount_id' => $discountId,
                'discount_source' => $source,
                'discount_type' => $type,
                'discount_value' => $value,
                'discount_amount' => $amount,
                'total' => $total,
                'total_base' => $total, // base currency is USD
                'paid_amount' => 0,
                'change_amount' => 0,
                'payment_status' => $total > 0 ? 'unpaid' : 'paid',
                'status' => $hold ? 'hold' : 'completed',
                'note' => $data['note'] ?? null,
                'created_by' => $user->id,
                'sold_at' => now(),
            ]);

            // forceFill: not lost if the column is missing from $fillable
            $sale->forceFill(['exchange_rate_id' => $snapshot['exchange_rate_id'], ...$tax['columns']])->save();

            foreach ($lines as $line) {
                $sale->items()->forceCreate($line);
            }

            // Deduct stock immediately (both Hold and Completed)
            $this->deductStockForSale($sale, $user->id);

            if (! $hold) {
                $payments = $this->paymentsFor($data['pay_mode'] ?? 'full', $total, $data['payments'] ?? []);
                $this->finalizePaymentAndStats($sale, $user, $payments);
            }

            return $sale->refresh();
        });
    }

    /** Totals for the POS screen: same maths as create(), nothing is saved */
    public function quote(User $user, array $data, ?int $locationId = null): array
    {
        $locationId ??= $this->openShift($user)->register->location_id;
        $customer = $this->resolveCustomer($user, $data);

        $lines = $this->buildLines($locationId, $data['items'], false);
        $subtotal = round(collect($lines)->sum('line_total'), 2);

        [, $source, $type, $value, $amount, $discountName, $discountScope, $discountTarget, $appliedDiscounts] = $this->orderDiscount($data, $customer, $subtotal, $lines);

        return [
            'lines' => collect($lines)->keyBy('variant_id')->all(),
            'subtotal' => $subtotal,
            'source' => $source,
            'discount_name' => $discountName,
            'discount_scope' => $discountScope,
            'discount_target' => $discountTarget,
            'discount_type' => $type,
            'discount_value' => $value,
            'discount' => $amount,
            'applied_discounts' => $appliedDiscounts,
            'tax' => ($tax = $this->tax((int) $user->client_id, $data, round(max(0, $subtotal - $amount), 2)))['columns'],
            'total' => $tax['total'],
            'customer_discount' => $this->customerDiscount($customer),
        ];
    }

    /** hold -> hold: return old stock, replace items, and deduct new stock */
    public function update(Sale $sale, User $user, array $data): Sale
    {
        return DB::transaction(function () use ($sale, $user, $data) {
            $s = Sale::withoutGlobalScopes()->whereKey($sale->id)->lockForUpdate()->first();

            if ($s->status !== 'hold') {
                throw new StockException('Only held sales can be edited.');
            }

            // Return previously held stock before replacing items
            $this->restoreStockForSale($s, $user->id, "Hold edit {$s->invoice_no}");

            $customerId = array_key_exists('customer_id', $data) ? $data['customer_id'] : $s->customer_id;
            $customer = $customerId ? Customer::with('group')->find($customerId) : null;
            $this->assertUsd($data['currency'] ?? $s->currency);
            $snapshot = Money::snapshot($s->client_id);

            $lines = $this->buildLines($s->location_id, $data['items']);
            $subtotal = round(collect($lines)->sum('line_total'), 2);

            [$discountId, $source, $type, $value, $amount] = $this->orderDiscount($data, $customer, $subtotal, $lines);

            $tax = $this->tax((int) $s->client_id, $data + ['tax_id' => $s->tax_id], round(max(0, $subtotal - $amount), 2));
            $total = $tax['total'];

            $s->items()->delete();
            foreach ($lines as $line) {
                $s->items()->forceCreate($line);
            }
            $s->forceFill([...$snapshot, ...$tax['columns']])->save();

            $s->update([
                'customer_id' => $customer?->id,
                'subtotal' => $subtotal,
                'discount_id' => $discountId,
                'discount_source' => $source,
                'discount_type' => $type,
                'discount_value' => $value,
                'discount_amount' => $amount,
                'total' => $total,
                'total_base' => $total,
                'note' => array_key_exists('note', $data) ? $data['note'] : $s->note,
            ]);

            // Deduct stock for the updated items
            $this->deductStockForSale($s, $user->id);

            return $s->refresh();
        });
    }

    public function deleteHold(Sale $sale, User $user): void
    {
        DB::transaction(function () use ($sale, $user) {
            $s = Sale::withoutGlobalScopes()->whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if ($s->status !== 'hold') {
                throw new StockException('Only held sales can be deleted.');
            }

            $this->restoreStockForSale($s, $user->id, "Hold deleted {$s->invoice_no}");
            $s->delete();
        });
    }

    public function checkout(Sale $sale, User $user, array $payments = [], string $payMode = 'full'): Sale
    {
        return DB::transaction(function () use ($sale, $user, $payments, $payMode) {
            $s = Sale::withoutGlobalScopes()->whereKey($sale->id)->lockForUpdate()->first();

            if ($s->status !== 'hold') {
                throw new StockException('Only held sales can be checked out.');
            }

            $shift = $this->openShift($user);
            if ($shift->register->location_id !== $s->location_id) {
                throw new StockException("Open a shift at this sale's location first.");
            }

            $payments = $this->paymentsFor($payMode, (float) $s->total, $payments);

            $s->forceFill(['cash_shift_id' => $shift->id, ...Money::snapshot($s->client_id)])->save();
            $this->finalizePaymentAndStats($s, $user, $payments);

            return $s->refresh();
        });
    }

    /** Collect another payment (re-pay) on a Due (unpaid) or Partial completed sale */
    public function addPayment(Sale $sale, User $user, array $payments): Sale
    {
        return DB::transaction(function () use ($sale, $user, $payments) {
            $s = Sale::withoutGlobalScopes()->whereKey($sale->id)->lockForUpdate()->first();

            if ($s->status !== 'completed') {
                throw new StockException('Payments can only be added to completed sales.');
            }

            $remaining = round((float) $s->total - (float) $s->paid_amount, 2);
            if ($remaining <= 0) {
                throw new StockException('This sale is already fully paid.');
            }

            if (empty($payments)) {
                throw new StockException('Payment is required.');
            }

            $this->openShift($user);
            $this->savePayments($s, $payments, $user->id, true);

            return $s->refresh();
        });
    }

    /** completed -> void: stock goes back (Standard & Combo), customer totals are reduced */
    public function void(Sale $sale, User $user, string $reason): Sale
    {
        return DB::transaction(function () use ($sale, $user, $reason) {
            $s = Sale::withoutGlobalScopes()->whereKey($sale->id)->lockForUpdate()->first();

            if ($s->status !== 'completed') {
                throw new StockException('Only completed sales can be voided.');
            }

            if ($s->cash_shift_id && CashShift::withoutGlobalScopes()->whereKey($s->cash_shift_id)->value('status') === 'closed') {
                throw new StockException('The shift of this sale is already closed.');
            }

            $this->restoreStockForSale($s, $user->id, "Void {$s->invoice_no}");
            $this->bumpCustomer($s, -1);

            if ($s->discount_id) {
                Discount::withoutGlobalScopes()->whereKey($s->discount_id)->where('used_count', '>', 0)->decrement('used_count');
            }

            $s->update([
                'status' => 'void',
                'voided_by' => $user->id,
                'void_reason' => $reason,
                'voided_at' => now(),
            ]);

            return $s->refresh();
        });
    }

    /* ------------------------------------------------------------------ */

    private function finalizePaymentAndStats(Sale $sale, User $user, array $payments): void
    {
        if ($sale->discount_id) {
            $d = Discount::withoutGlobalScopes()->whereKey($sale->discount_id)->lockForUpdate()->first();
            $valid = $d && Discount::withoutGlobalScopes()->currentlyValid()->whereKey($d->id)->exists();

            if (! $valid || ! $d->is_active || ($d->usage_limit !== null && $d->used_count >= $d->usage_limit)) {
                throw new StockException('Coupon is no longer available.');
            }
            $d->increment('used_count');
        }

        $this->savePayments($sale, $payments, $user->id, false);
        $this->bumpCustomer($sale, 1);

        $sale->update(['status' => 'completed', 'sold_at' => now()]);
    }

    /** Deduct stock for Standard (0) and Combo (2) items; skip Service (1). */
    private function deductStockForSale(Sale $sale, int $userId): void
    {
        $items = $sale->items()
            ->with('variant.product.comboItems.variant.product')
            ->orderBy('variant_id')
            ->get();

        foreach ($items as $i) {
            $product = $i->variant?->product;
            $type = (int) ($product?->type ?? 0);

            if ($type === 1) {
                continue; // Service: no stock
            }

            if ($type === 2) {
                foreach ($i->combo_choices ?? [] as $p) {
                    if ($p['service']) {
                        continue;
                    }
                    $this->stock->move(
                        clientId: $sale->client_id, locationId: $sale->location_id, variantId: $p['variant_id'],
                        type: 'sale', qty: -$p['quantity'] * (int) $i->quantity,
                        unitCost: $this->variantCost($sale->location_id, $p['variant_id'], $p['cost']),
                        refType: 'sales', refId: (string) $sale->id,
                        note: "Invoice {$sale->invoice_no} (Combo: {$product->name_en})", userId: $userId,
                    );
                }

                continue;
            }

            $this->stock->move(
                clientId: $sale->client_id,
                locationId: $sale->location_id,
                variantId: $i->variant_id,
                type: 'sale',
                qty: -(int) $i->quantity,
                unitCost: (float) $i->unit_cost,
                refType: 'sales',
                refId: (string) $sale->id,
                note: "Invoice {$sale->invoice_no}",
                userId: $userId,
            );
        }
    }

    private function restoreStockForSale(Sale $sale, int $userId, string $notePrefix): void
    {
        $net = [];

        foreach ($sale->stockMovements() as $m) {
            if (! $m->variant_id) {
                continue;
            }

            $qty = abs((int) ($m->quantity ?? $m->qty ?? 0));

            if ($m->type === 'sale') {
                $net[$m->variant_id]['qty'] = ($net[$m->variant_id]['qty'] ?? 0) + $qty;
                $net[$m->variant_id]['cost'] = (float) ($m->unit_cost ?? 0);
            } elseif ($m->type === 'sale_void') {
                $net[$m->variant_id]['qty'] = ($net[$m->variant_id]['qty'] ?? 0) - $qty;
            }
        }

        foreach ($net as $variantId => $row) {
            if (($row['qty'] ?? 0) <= 0) {
                continue;
            }

            $this->stock->move(
                clientId: $sale->client_id,
                locationId: $sale->location_id,
                variantId: $variantId,
                type: 'sale_void',
                qty: $row['qty'],
                unitCost: (float) ($row['cost'] ?? 0),
                refType: 'sales',
                refId: (string) $sale->id,
                note: $notePrefix,
                userId: $userId,
            );
        }
    }

    private function variantCost(int $locationId, string $variantId, float $fallback = 0): float
    {
        $avg = (float) Stock::withoutGlobalScopes()
            ->where('location_id', $locationId)
            ->where('variant_id', $variantId)
            ->value('avg_cost');

        return $avg > 0 ? $avg : $fallback;
    }

    /** Accepts USD and KHR rows on the same sale. */
    private function savePayments(Sale $sale, array $payments, int $userId, bool $append = false): void
    {
        $total = (float) $sale->total;
        $snapshot = Money::snapshot($sale->client_id); // from the server, never from the browser/API
        $khrRate = $snapshot['exchange_rate_id'] ? (float) $snapshot['exchange_rate'] : 0.0;

        $methods = PaymentMethod::withoutGlobalScopes()
            ->whereIn('id', collect($payments)->pluck('payment_method_id'))
            ->get()
            ->keyBy('id');

        $added = 0.0;
        $cash = 0.0;
        $khr = 0.0;
        $cashRow = null;
        // the shift that receives the money (a due can be paid in a later shift)
        $shiftId = CashShift::withoutGlobalScopes()->where('cashier_id', $userId)->where('status', 'open')->value('id');

        foreach ($payments as $p) {
            $amount = Money::number($p['amount'] ?? 0);
            if ($amount <= 0) {
                continue;
            }

            $currency = strtoupper(($p['currency'] ?? '') ?: $sale->currency);
            if (! in_array($currency, ['USD', 'KHR'], true)) {
                throw new StockException('Only USD and KHR are accepted.');
            }
            if ($currency !== $sale->currency && $khrRate <= 0) {
                throw new StockException('Set the exchange rate first.');
            }

            $method = $methods->get($p['payment_method_id'])
                ?? throw new StockException('Payment method not found.');

            if ($currency === 'KHR' && $sale->currency !== 'KHR' && ! $method->is_cash) {
                throw new StockException('Riel is accepted with a cash method only.');
            }

            $base = Money::convert($amount, $currency, $sale->currency, $khrRate);

            $row = $sale->payments()->forceCreate([
                'cash_shift_id' => $shiftId,
                'payment_method_id' => $method->id,
                'amount' => $amount,
                'currency' => $currency,
                // riel per USD on the day of this payment
                ...$snapshot,
                'amount_base' => round($base, 2),
                'reference_no' => $p['reference_no'] ?? null,
                'created_by' => $userId,
                'paid_at' => now(),
            ]);

            $added += $base;
            $khr += $currency === 'KHR' ? $amount : 0;
            if ($method->is_cash) {
                $cash += $base;
                $cashRow ??= $row;
            }
        }

        $previouslyPaid = $append ? (float) $sale->paid_amount : 0.0;
        $totalPaid = $previouslyPaid + $added;
        if (Money::isRoundingShort($total, $totalPaid, $khr, $sale->currency, $khrRate)) {
            $totalPaid = $total;
        }
        $totalPaid = round($totalPaid, 2);

        $change = max(round($totalPaid - $total, 2), 0);
        $previousChange = $append ? (float) $sale->change_amount : 0.0;
        $newChange = max(round($change - $previousChange, 2), 0);

        if ($newChange > round($cash, 2) + 0.005) {
            throw new StockException('Overpayment can only be given back as cash change.');
        }

        // remember which notes went out, so the drawer can be counted
        if ($newChange > 0 && $cashRow) {
            $typed = collect($payments)->first(fn($p) => isset($p['change_usd']) || isset($p['change_khr'])) ?? [];
            $split = Money::resolveChange($newChange, $khrRate, $typed['change_usd'] ?? '', $typed['change_khr'] ?? '');
            if (! $split['ok']) {
                throw new StockException('The change in USD and riel does not match the change due.');
            }
            $cashRow->forceFill(['change_usd' => $split['usd'], 'change_khr' => $split['khr']])->save();
        }

        $sale->forceFill([
            'paid_amount' => $totalPaid,
            'change_amount' => $change,
            'payment_status' => $totalPaid >= $total ? 'paid' : ($totalPaid > 0 ? 'partial' : 'unpaid'),
        ])->save();
    }

    /** Prices and costs come from the server, never from the client. */
    private function buildLines(int $locationId, array $items, bool $strict = true): array
    {
        $variants = Variant::with('product.comboItems.variant')
            ->whereIn('id', collect($items)->pluck('variant_id'))
            ->get()
            ->keyBy('id');

        $costs = Stock::withoutGlobalScopes()
            ->where('location_id', $locationId)
            ->whereIn('variant_id', $variants->keys())
            ->pluck('avg_cost', 'variant_id');

        $lines = [];

        foreach ($items as $i) {
            $v = $variants[$i['variant_id']] ?? null;

            if (! $v || ! $v->is_active) {
                throw new StockException(($v?->sku ?? $i['variant_id']) . ' is not active.');
            }

            $price = (float) $v->price;
            $cost = (float) ($costs[$v->id] ?? 0) ?: (float) $v->cost_price;
            $parts = null;

            if ((int) ($v->product?->type ?? 0) === 2) {
                $parts = app(ComboResolver::class)->resolve($v, $i['choices'] ?? [], $strict);
                // a dearer choice adds its difference to the set price
                $price = round($price + collect($parts)->sum(fn($p) => $p['extra'] * $p['quantity']), 2);
                $cost = $cost ?: round(collect($parts)->sum(fn($p) => $p['cost'] * $p['quantity']), 2);
            }

            $gross = round($i['quantity'] * $price, 2);
            $type = $i['discount_type'] ?? null;
            $value = (float) ($i['discount_value'] ?? 0);
            $discount = $this->off($type, $value, $gross);

            $lines[] = [
                'product_id' => $v->product_id,
                'variant_id' => $v->id,
                'product_name_en' => $v->product->name_en,
                'product_name_kh' => $v->product->name_kh,
                'variant_name_en' => $v->name_en,
                'variant_name_kh' => $v->name_kh,
                'combo_choices' => $parts,
                'sku' => $v->sku,
                'quantity' => $i['quantity'],
                'unit_price' => $price,
                'unit_cost' => $cost,
                'discount_type' => $discount > 0 ? $type : null,
                'discount_value' => $discount > 0 ? $value : 0,
                'discount_amount' => $discount,
                'tax_amount' => 0,
                'line_total' => round($gross - $discount, 2),
            ];
        }

        return $lines;
    }

    /** Stack ALL applicable discounts sequentially: Customer/Group + Coupon/Auto + Manual */
    private function orderDiscount(array $data, ?Customer $customer, float $subtotal, array $lines): array
    {
        $running = $subtotal;
        $totalAmount = 0.0;
        $applied = [];
        $discountId = null;
        $discountScope = 'order';
        $discountTarget = null;

        if ($cd = $this->customerDiscount($customer)) {
            $amt = $this->off($cd['type'], $cd['value'], $running);
            if ($amt > 0) {
                $running = round(max(0, $running - $amt), 2);
                $totalAmount = round($totalAmount + $amt, 2);
                $applied[] = [
                    'source' => $cd['source'],
                    'name' => $cd['name'],
                    'type' => $cd['type'],
                    'value' => $cd['value'],
                    'amount' => $amt,
                ];
            }
        }

        if (! empty($data['coupon_code'])) {
            $d = Discount::currentlyValid()->where('code', $data['coupon_code'])->first();

            if (! $d) {
                throw new StockException('Coupon is invalid or expired.');
            }
            if ($subtotal < (float) $d->min_order_amount) {
                throw new StockException("Minimum order amount is {$d->min_order_amount}.");
            }
            if ($d->customer_group_id && $customer?->customer_group_id !== $d->customer_group_id) {
                throw new StockException('This coupon is not available for this customer.');
            }

            $base = $d->scope === 'order' ? $running : min($this->couponBase($d, $lines, $subtotal), $running);

            if ($d->scope !== 'order' && $base <= 0) {
                throw new StockException('This coupon does not apply to any item in the cart.');
            }

            $amt = min($d->calculate($base), $running);
            if ($amt > 0) {
                $discountId = $d->id;
                $discountScope = $d->scope;
                $discountTarget = $this->discountTarget($d);
                $running = round(max(0, $running - $amt), 2);
                $totalAmount = round($totalAmount + $amt, 2);
                $applied[] = [
                    'source' => 'promotion',
                    'name' => $d->name_en ?: $d->code,
                    'type' => $d->type,
                    'value' => (float) $d->value,
                    'amount' => $amt,
                ];
            }
        } elseif ($auto = $this->bestAutoDiscount($customer, $running, $lines)) {
            [$aId,, $aType, $aVal, $aAmt, $aName, $aScope, $aTarget] = $auto;
            $amt = min($aAmt, $running);
            if ($amt > 0) {
                $discountId = $aId;
                $discountScope = $aScope;
                $discountTarget = $aTarget;
                $running = round(max(0, $running - $amt), 2);
                $totalAmount = round($totalAmount + $amt, 2);
                $applied[] = [
                    'source' => 'promotion',
                    'name' => $aName,
                    'type' => $aType,
                    'value' => $aVal,
                    'amount' => $amt,
                ];
            }
        }

        if (! empty($data['discount']['type']) && (float) ($data['discount']['value'] ?? 0) > 0 && $running > 0) {
            $t = $data['discount']['type'];
            $v = (float) $data['discount']['value'];
            $amt = $this->off($t, $v, $running);

            if ($amt > 0) {
                $running = round(max(0, $running - $amt), 2);
                $totalAmount = round($totalAmount + $amt, 2);
                $applied[] = [
                    'source' => 'manual',
                    'name' => 'Order discount',
                    'type' => $t,
                    'value' => $v,
                    'amount' => $amt,
                ];
            }
        }

        if (empty($applied)) {
            return [null, null, null, 0, 0.0, null, null, null, []];
        }

        $primary = $applied[0];
        $combinedName = collect($applied)->pluck('name')->filter()->implode(' + ');

        return [
            $discountId,
            $primary['source'],
            $primary['type'],
            $primary['value'],
            $totalAmount,
            $combinedName ?: null,
            $discountScope,
            $discountTarget,
            $applied,
        ];
    }

    private function bestAutoDiscount(?Customer $customer, float $subtotal, array $lines): ?array
    {
        $discounts = Discount::currentlyValid()
            ->whereNull('code')
            ->where('min_order_amount', '<=', $subtotal)
            ->where(function ($q) use ($customer) {
                $q->whereNull('customer_group_id');
                if ($customer?->customer_group_id) {
                    $q->orWhere('customer_group_id', $customer->customer_group_id);
                }
            })
            ->get();

        $best = null;
        $bestAmount = 0.0;

        foreach ($discounts as $d) {
            $base = $this->couponBase($d, $lines, $subtotal);
            if ($base <= 0) {
                continue;
            }

            $amount = $d->calculate($base);
            if ($amount > $bestAmount) {
                $bestAmount = $amount;
                $best = [
                    $d->id,
                    'promotion',
                    $d->type,
                    (float) $d->value,
                    $amount,
                    $d->name_en,
                    $d->scope,
                    $this->discountTarget($d),
                ];
            }
        }

        return $best;
    }

    private function discountTarget(Discount $d): ?string
    {
        return match ($d->scope) {
            'product' => $d->products()->pluck('name_en')->take(3)->join(', ') ?: null,
            'category' => $d->categories()->pluck('name_en')->take(3)->join(', ') ?: null,
            default => null,
        };
    }

    private function couponBase(Discount $d, array $lines, float $subtotal): float
    {
        if ($d->scope === 'order') {
            return $subtotal;
        }

        $lines = collect($lines);

        $productIds = match ($d->scope) {
            'product' => $d->products()->pluck('products.id')->all(),
            'category' => Product::query()
                ->whereIn('id', $lines->pluck('product_id'))
                ->whereIn('category_id', $this->couponCategoryIds($d))
                ->pluck('id')
                ->all(),
            default => [],
        };

        return round((float) $lines->whereIn('product_id', $productIds)->sum('line_total'), 2);
    }

    private function couponCategoryIds(Discount $d): array
    {
        $parents = Category::query()->pluck('parent_id', 'id');
        $ids = $d->categories()->pluck('categories.id')->all();
        $next = $ids;

        while ($next) {
            $next = $parents->filter(fn($parent) => in_array($parent, $next))->keys()->diff($ids)->all();
            $ids = [...$ids, ...$next];
        }

        return $ids;
    }

    public function customerDiscount(?Customer $customer): ?array
    {
        if (! $customer || $customer->is_default) {
            return null;
        }

        if ($customer->discount_type && (float) $customer->discount_value > 0) {
            return [
                'source' => 'customer',
                'type' => $customer->discount_type,
                'value' => (float) $customer->discount_value,
                'name' => $customer->name_en,
            ];
        }

        $g = $customer->relationLoaded('group') ? $customer->group : $customer->group()->first();

        if ($g && $g->is_active && $g->discount_type && (float) $g->discount_value > 0) {
            return [
                'source' => 'group',
                'type' => $g->discount_type,
                'value' => (float) $g->discount_value,
                'name' => $g->name_en,
            ];
        }

        return null;
    }

    private function off(?string $type, float $value, float $base): float
    {
        if (! $type || $value <= 0) {
            return 0.0;
        }

        $off = $type === 'percent' ? $base * $value / 100 : $value;

        return round(min($off, $base), 2);
    }

    private function bumpCustomer(Sale $sale, int $sign): void
    {
        if (! $sale->customer_id) {
            return;
        }

        $c = Customer::withoutGlobalScopes()->whereKey($sale->customer_id)->lockForUpdate()->first();
        if (! $c) {
            return;
        }

        $discount = round(Money::convert(
            (float) $sale->discount_amount + (float) $sale->items()->sum('discount_amount'),
            $sale->currency,
            'USD',
            (float) $sale->exchange_rate,
        ), 2);

        $c->forceFill([
            'total_spent' => max(round((float) $c->total_spent + $sign * (float) $sale->total_base, 2), 0),
            'total_orders' => max($c->total_orders + $sign, 0),
            'total_discount' => max(round((float) $c->total_discount + $sign * $discount, 2), 0),
        ]);

        if ($sign > 0) {
            $c->first_purchase_at ??= now();
            $c->last_purchase_at = now();

            $best = CustomerGroup::withoutGlobalScopes()
                ->where('client_id', $c->client_id)
                ->where('is_active', true)
                ->where('min_total_spent', '<=', $c->total_spent)
                ->orderByDesc('min_total_spent')
                ->first();

            $current = $c->customer_group_id ? CustomerGroup::withoutGlobalScopes()->find($c->customer_group_id) : null;

            if ($best && (! $current || (float) $best->min_total_spent > (float) $current->min_total_spent)) {
                $c->customer_group_id = $best->id;
            }
        }

        $c->save();
    }

    /** Variant prices are USD, so the sale is USD. Riel is a way of paying. */
    private function assertUsd(string $currency): void
    {
        if (strtoupper($currency) !== 'USD') {
            throw new StockException('Sales are priced in USD. Riel is accepted as payment.');
        }
    }

    private function tax(int $clientId, array $data, float $net): array
    {
        // same rule as the selling screen: the client's taxes and shared ones
        $query = \App\Models\Tax::where('is_active', true)
            ->where(fn($q) => $q->where('client_id', $clientId)->orWhereNull('client_id'));
        $tax = array_key_exists('tax_id', $data)
            ? ($data['tax_id'] ? $query->find($data['tax_id']) : null)
            : $query->where('is_default', true)->first();
        $rate = (float) ($tax?->rate ?? 0);
        $inclusive = strtolower((string) $tax?->tax_type) === 'inclusive';
        $amount = round($inclusive ? $net - $net / (1 + $rate / 100) : $net * $rate / 100, 2);

        return [
            'columns' => ['tax_id' => $tax?->id, 'tax_name' => $tax?->name_en, 'tax_rate' => $rate, 'tax_type' => $tax?->tax_type, 'tax_amount' => $amount],
            'total' => round($inclusive ? $net : $net + $amount, 2),
        ];
    }

    private function openShift(User $user): CashShift
    {
        return CashShift::withoutGlobalScopes()->with('register')
            ->where('cashier_id', $user->id)
            ->where('status', 'open')
            ->first()
            ?? throw new StockException('Open a cash shift before selling.');
    }

    /** customer_id absent => default customer (web page default); null => walk-in */
    private function resolveCustomer(User $user, array $data): ?Customer
    {
        if (array_key_exists('customer_id', $data)) {
            return $data['customer_id'] ? Customer::with('group')->find($data['customer_id']) : null;
        }

        return Customer::with('group')
            ->where('client_id', $user->client_id)
            ->where('is_default', true)
            ->where('is_active', true)
            ->first();
    }

    /** Same rule as the web page: no payment + not Due + total > 0 => error */
    private function paymentsFor(string $payMode, float $total, array $payments): array
    {
        if ($payMode === 'due') {
            return [];
        }

        $paid = collect($payments)->sum(fn($p) => (float) ($p['amount'] ?? 0));

        if ($total > 0 && $paid <= 0) {
            throw new StockException('Enter a payment amount or switch to Pay Later (Due).');
        }

        return $payments;
    }
}
