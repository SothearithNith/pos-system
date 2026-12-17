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
use Illuminate\Support\Facades\DB;

class SaleService
{
    public function __construct(private StockService $stock) {}

    /** Create a completed sale (default) or a held one ("hold": true) */
    public function create(User $user, array $data): Sale
    {
        return DB::transaction(function () use ($user, $data) {
            $shift = $this->openShift($user);
            $locationId = $shift->register->location_id;
            $rate = (float) ($data['exchange_rate'] ?? 1);

            $customer = isset($data['customer_id']) ? Customer::with('group')->find($data['customer_id']) : null;

            $lines = $this->buildLines($locationId, $data['items']);
            $subtotal = round(collect($lines)->sum('line_total'), 2);

            [$discountId, $source, $type, $value, $amount] = $this->orderDiscount($data, $customer, $subtotal, $lines);

            $total = round($subtotal - $amount, 2);
            $hold = (bool) ($data['hold'] ?? false) || (empty($data['payments']) && $total > 0);

            $sale = Sale::create([
                'client_id' => $user->client_id,
                'location_id' => $locationId,
                'customer_id' => $customer?->id,
                'cash_shift_id' => $shift->id,
                'invoice_no' => CodeGenerator::generate($user->client_id, 'invoice', 'INV'),
                'currency' => $data['currency'] ?? 'USD',
                'exchange_rate' => $rate,
                'subtotal' => $subtotal,
                'discount_id' => $discountId,
                'discount_source' => $source,
                'discount_type' => $type,
                'discount_value' => $value,
                'discount_amount' => $amount,
                'tax_amount' => 0,
                'total' => $total,
                'total_base' => round($total * $rate, 2),
                'status' => $hold ? 'hold' : 'completed',
                'note' => $data['note'] ?? null,
                'created_by' => $user->id,
                'sold_at' => now(),
            ]);

            $sale->items()->createMany($lines);

            if (! $hold) {
                $this->finalize($sale, $user, $data['payments'] ?? []);
            }

            return $sale->refresh();
        });
    }

    /** Totals for the POS screen: same maths as create(), nothing is saved */
    public function quote(User $user, array $data, ?int $locationId = null): array
    {
        $locationId ??= $this->openShift($user)->register->location_id;
        $customer = isset($data['customer_id']) ? Customer::with('group')->find($data['customer_id']) : null;

        $lines = $this->buildLines($locationId, $data['items']);
        $subtotal = round(collect($lines)->sum('line_total'), 2);

        [, $source, $type, $value, $amount, $discountName, $discountScope, $discountTarget] = $this->orderDiscount($data, $customer, $subtotal, $lines);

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
            'total' => round($subtotal - $amount, 2),
            'customer_discount' => $this->customerDiscount($customer),
        ];
    }


    /** hold -> hold: replace items and recalculate. Stock and payments are untouched until checkout. */
    public function update(Sale $sale, User $user, array $data): Sale
    {
        return DB::transaction(function () use ($sale, $data) {
            $s = Sale::withoutGlobalScopes()->whereKey($sale->id)->lockForUpdate()->first();

            if ($s->status !== 'hold') {
                throw new StockException('Only held sales can be edited.');
            }

            $customerId = array_key_exists('customer_id', $data) ? $data['customer_id'] : $s->customer_id;
            $customer = $customerId ? Customer::with('group')->find($customerId) : null;
            $rate = (float) ($data['exchange_rate'] ?? $s->exchange_rate);

            $lines = $this->buildLines($s->location_id, $data['items']);
            $subtotal = round(collect($lines)->sum('line_total'), 2);

            [$discountId, $source, $type, $value, $amount] = $this->orderDiscount($data, $customer, $subtotal, $lines);

            $total = round($subtotal - $amount, 2);

            $s->items()->delete();
            $s->items()->createMany($lines);

            $s->update([
                'customer_id' => $customer?->id,
                'currency' => $data['currency'] ?? $s->currency,
                'exchange_rate' => $rate,
                'subtotal' => $subtotal,
                'discount_id' => $discountId,
                'discount_source' => $source,
                'discount_type' => $type,
                'discount_value' => $value,
                'discount_amount' => $amount,
                'total' => $total,
                'total_base' => round($total * $rate, 2),
                'note' => array_key_exists('note', $data) ? $data['note'] : $s->note,
            ]);

            return $s->refresh();
        });
    }

    public function checkout(Sale $sale, User $user, array $payments): Sale
    {
        return DB::transaction(function () use ($sale, $user, $payments) {
            $s = Sale::withoutGlobalScopes()->whereKey($sale->id)->lockForUpdate()->first();

            if ($s->status !== 'hold') {
                throw new StockException('Only held sales can be checked out.');
            }

            $shift = $this->openShift($user);
            if ($shift->register->location_id !== $s->location_id) {
                throw new StockException("Open a shift at this sale's location first.");
            }

            $s->update(['cash_shift_id' => $shift->id]);
            $this->finalize($s, $user, $payments);

            return $s->refresh();
        });
    }

    /** completed -> void: stock goes back, customer totals are reduced */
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

            foreach ($s->items()->whereNotNull('variant_id')->orderBy('variant_id')->get() as $i) {
                $this->stock->move(
                    clientId: $s->client_id,
                    locationId: $s->location_id,
                    variantId: $i->variant_id,
                    type: 'sale_void',
                    qty: $i->quantity,
                    unitCost: (float) $i->unit_cost,
                    refType: 'sales',
                    refId: (string) $s->id,
                    note: "Void {$s->invoice_no}",
                    userId: $user->id,
                );
            }

            $this->bumpCustomer($s, -1);

            if ($s->discount_id && $s->discount_source === 'promotion') {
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

    /** stock out + payments + customer totals + status */
    private function finalize(Sale $sale, User $user, array $payments): void
    {
        foreach ($sale->items()->orderBy('variant_id')->get() as $i) {
            $this->stock->move(
                clientId: $sale->client_id,
                locationId: $sale->location_id,
                variantId: $i->variant_id,
                type: 'sale',
                qty: -$i->quantity,
                unitCost: (float) $i->unit_cost,
                refType: 'sales',
                refId: (string) $sale->id,
                note: "Invoice {$sale->invoice_no}",
                userId: $user->id,
            );
        }

        if ($sale->discount_id && $sale->discount_source === 'promotion') {
            $d = Discount::withoutGlobalScopes()->whereKey($sale->discount_id)->lockForUpdate()->first();

            $valid = $d && Discount::withoutGlobalScopes()->currentlyValid()->whereKey($d->id)->exists();

            if (! $valid || ! $d->is_active || ($d->usage_limit !== null && $d->used_count >= $d->usage_limit)) {
                throw new StockException('Coupon is no longer available.');
            }
            $d->increment('used_count');
        }

        $this->savePayments($sale, $payments, $user->id);
        $this->bumpCustomer($sale, 1);

        $sale->update(['status' => 'completed', 'sold_at' => now()]);
    }

    private function savePayments(Sale $sale, array $payments, int $userId): void
    {
        $total = (float) $sale->total;

        if ($total > 0 && empty($payments)) {
            throw new StockException('Payment is required.');
        }

        $rate = (float) $sale->exchange_rate;
        $methods = PaymentMethod::withoutGlobalScopes()
            ->whereIn('id', collect($payments)->pluck('payment_method_id'))->get()->keyBy('id');

        $paid = 0.0;
        $cash = 0.0;

        foreach ($payments as $p) {
            $currency = $p['currency'] ?? $sale->currency;
            $payRate = $currency === $sale->currency ? $rate : (float) ($p['exchange_rate'] ?? 0);

            if ($payRate <= 0) {
                throw new StockException("Exchange rate is required for {$currency} payments.");
            }

            // amount_base = the payment converted into the SALE currency
            $base = round($p['amount'] * $payRate / $rate, 2);

            $sale->payments()->create([
                'payment_method_id' => $p['payment_method_id'],
                'amount' => $p['amount'],
                'currency' => $currency,
                'exchange_rate' => $payRate,
                'amount_base' => $base,
                'reference_no' => $p['reference_no'] ?? null,
                'created_by' => $userId,
                'paid_at' => now(),
            ]);

            $paid += $base;
            if ($methods[$p['payment_method_id']]->is_cash) {
                $cash += $base;
            }
        }

        $paid = round($paid, 2);
        $change = max(round($paid - $total, 2), 0);

        if ($change > round($cash, 2)) {
            throw new StockException('Overpayment can only be given back as cash change.');
        }

        $sale->forceFill([
            'paid_amount' => $paid,
            'change_amount' => $change,
            'payment_status' => $paid >= $total ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid'),
        ])->save();
    }

    /** Prices and costs come from the server, never from the client. */
    private function buildLines(int $locationId, array $items): array
    {
        $variants = Variant::with('product')->whereIn('id', collect($items)->pluck('variant_id'))->get()->keyBy('id');
        $costs = Stock::withoutGlobalScopes()->where('location_id', $locationId)
            ->whereIn('variant_id', $variants->keys())->pluck('avg_cost', 'variant_id');

        $lines = [];

        foreach ($items as $i) {
            $v = $variants[$i['variant_id']];

            if (! $v->is_active) {
                throw new StockException("{$v->sku} is not active.");
            }

            $gross = round($i['quantity'] * (float) $v->price, 2);
            $type = $i['discount_type'] ?? null;
            $value = (float) ($i['discount_value'] ?? 0);
            $discount = $this->off($type, $value, $gross);
            $cost = (float) ($costs[$v->id] ?? 0) ?: (float) $v->cost_price;

            $lines[] = [
                'product_id' => $v->product_id,
                'variant_id' => $v->id,
                'product_name_en' => $v->product->name_en,
                'product_name_kh' => $v->product->name_kh,
                'variant_name_en' => $v->name_en,
                'variant_name_kh' => $v->name_kh,
                'sku' => $v->sku,
                'quantity' => $i['quantity'],
                'unit_price' => $v->price,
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

    /** coupon > manual > auto promotion > customer personal > customer group */
    private function orderDiscount(array $data, ?Customer $customer, float $subtotal, array $lines): array
    {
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

            $base = $this->couponBase($d, $lines, $subtotal);

            if ($d->scope !== 'order' && $base <= 0) {
                throw new StockException('This coupon does not apply to any item in the cart.');
            }

            return [
                $d->id,
                'promotion',
                $d->type,
                (float) $d->value,
                $d->calculate($base),
                $d->name_en ?: $d->code,
                $d->scope,
                $this->discountTarget($d),
            ];
        }

        if (! empty($data['discount'])) {
            $t = $data['discount']['type'];
            $v = (float) $data['discount']['value'];

            return [null, 'manual', $t, $v, $this->off($t, $v, $subtotal), null, 'order', null];
        }

        if ($auto = $this->bestAutoDiscount($customer, $subtotal, $lines)) {
            return $auto;
        }

        if ($cd = $this->customerDiscount($customer)) {
            return [
                null,
                $cd['source'],
                $cd['type'],
                $cd['value'],
                $this->off($cd['type'], $cd['value'], $subtotal),
                $cd['name'],
                'order',
                null,
            ];
        }

        return [null, null, null, 0, 0.0, null, null, null];
    }

    /** Find the active automatic discount (code IS NULL) that gives the highest discount amount. */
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

    /** Short description of what the promotion applies to (e.g. "Drinks, Snacks" or "Whole order"). */
    private function discountTarget(Discount $d): ?string
    {
        return match ($d->scope) {
            'product' => $d->products()->pluck('name_en')->take(3)->join(', ') ?: null,
            'category' => $d->categories()->pluck('name_en')->take(3)->join(', ') ?: null,
            default => null,
        };
    }

    /** The part of the order a coupon is calculated on (after item discounts). */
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
                ->pluck('id')->all(),
            default => [],
        };

        return round((float) $lines->whereIn('product_id', $productIds)->sum('line_total'), 2);
    }

    /** The coupon's categories plus all their subcategories. */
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

    /**
     * Discount a customer gets from the tables: their own discount (customers) first,
     * then the discount of their active group (customer_groups).
     *
     * @return array{source:string,type:string,value:float,name:?string}|null
     */
    public function customerDiscount(?Customer $customer): ?array
    {
        if (! $customer) {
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

    /** $sign = +1 sale, -1 void. Also upgrades the group on +1. */
    private function bumpCustomer(Sale $sale, int $sign): void
    {
        if (! $sale->customer_id) {
            return;
        }

        $c = Customer::withoutGlobalScopes()->whereKey($sale->customer_id)->lockForUpdate()->first();
        if (! $c) {
            return;
        }

        $discount = round(((float) $sale->discount_amount + (float) $sale->items()->sum('discount_amount')) * (float) $sale->exchange_rate, 2);

        $c->forceFill([
            'total_spent' => max(round((float) $c->total_spent + $sign * (float) $sale->total_base, 2), 0),
            'total_orders' => max($c->total_orders + $sign, 0),
            'total_discount' => max(round((float) $c->total_discount + $sign * $discount, 2), 0),
        ]);

        if ($sign > 0) {
            $c->first_purchase_at ??= now();
            $c->last_purchase_at = now();

            $best = CustomerGroup::withoutGlobalScopes()
                ->where('client_id', $c->client_id)->where('is_active', true)
                ->where('min_total_spent', '<=', $c->total_spent)
                ->orderByDesc('min_total_spent')->first();

            $current = $c->customer_group_id ? CustomerGroup::withoutGlobalScopes()->find($c->customer_group_id) : null;

            if ($best && (! $current || (float) $best->min_total_spent > (float) $current->min_total_spent)) {
                $c->customer_group_id = $best->id;
            }
        }

        $c->save();
    }

    private function openShift(User $user): CashShift
    {
        return CashShift::withoutGlobalScopes()->with('register')
            ->where('cashier_id', $user->id)->where('status', 'open')->first()
            ?? throw new StockException('Open a cash shift before selling.');
    }
}
