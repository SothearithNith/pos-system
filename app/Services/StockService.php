<?php

namespace App\Services;

use App\Exceptions\StockException;
use App\Models\Stock;
use App\Models\StockAdjustment;
use App\Models\StockCheck;
use App\Models\StockCheckItem;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\Variant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StockService
{
    public function move(
        int $clientId,
        int $locationId,
        string $variantId,
        string $type,
        int $qty,
        ?float $unitCost = null,
        ?string $refType = null,
        ?string $refId = null,
        ?string $note = null,
        ?int $userId = null,
        bool $allowNegative = false,
        ?int $supplierId = null,
    ): StockMovement {
        return DB::transaction(function () use (
            $clientId,
            $locationId,
            $variantId,
            $type,
            $qty,
            $unitCost,
            $refType,
            $refId,
            $note,
            $userId,
            $allowNegative,
            $supplierId
        ) {
            DB::table('stocks')->insertOrIgnore([
                'client_id' => $clientId,
                'location_id' => $locationId,
                'variant_id' => $variantId,
                'quantity' => 0,
                'min_quantity' => 0,
                'avg_cost' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $stock = Stock::withoutGlobalScopes()
                ->where('location_id', $locationId)
                ->where('variant_id', $variantId)
                ->lockForUpdate()
                ->first();

            $before = (int) $stock->quantity;
            $after  = $before + $qty;

            if ($after < 0 && ! $allowNegative) {
                $sku = Variant::whereKey($variantId)->value('sku') ?? $variantId;
                throw new StockException("Insufficient stock for {$sku} (available: {$before}, required: " . abs($qty) . ').');
            }

            // weighted average cost, only when stock comes in with a known cost
            $avg = (float) $stock->avg_cost;
            if ($qty > 0 && $unitCost !== null) {
                $avg = $before > 0
                    ? round((($before * $avg) + ($qty * $unitCost)) / $after, 2)
                    : $unitCost;
            }

            $stock->forceFill(['quantity' => $after, 'avg_cost' => $avg])->save();

            return StockMovement::withoutGlobalScopes()->create([
                'client_id' => $clientId,
                'location_id' => $locationId,
                'variant_id' => $variantId,
                'type' => $type,
                'quantity' => $qty,
                'balance_after' => $after,
                'unit_cost' => $unitCost,
                'supplier_id' => $supplierId,
                'reference_type' => $refType,
                'reference_id' => $refId,
                'note' => $note,
                'created_by' => $userId,
            ]);
        });
    }

    public function quantity(int $locationId, string $variantId): int
    {
        return (int) DB::table('stocks')
            ->where('location_id', $locationId)->where('variant_id', $variantId)->value('quantity');
    }

    public function avgCost(int $locationId, string $variantId): float
    {
        return (float) DB::table('stocks')
            ->where('location_id', $locationId)->where('variant_id', $variantId)->value('avg_cost');
    }

    private function lockedQuantity(int $locationId, string $variantId): int
    {
        return (int) DB::table('stocks')
            ->where('location_id', $locationId)->where('variant_id', $variantId)
            ->lockForUpdate()->value('quantity');
    }

    /* ---------------------------------------------------------------
     |  Opening stock
     | --------------------------------------------------------------- */

    public function opening(int $clientId, int $locationId, array $items, ?int $userId, ?int $defaultSupplierId = null): Collection
    {
        return DB::transaction(function () use ($clientId, $locationId, $items, $userId, $defaultSupplierId) {
            $movements = collect();

            foreach (collect($items)->sortBy('variant_id') as $i) {
                $exists = StockMovement::withoutGlobalScopes()
                    ->where('location_id', $locationId)
                    ->where('variant_id', $i['variant_id'])
                    ->exists();

                if ($exists) {
                    $sku = Variant::whereKey($i['variant_id'])->value('sku');
                    throw new StockException("Opening stock already exists for {$sku}. Use a stock adjustment instead.");
                }

                $cost = isset($i['unit_cost'])
                    ? (float) $i['unit_cost']
                    : (float) Variant::whereKey($i['variant_id'])->value('cost_price');

                $movements->push($this->move(
                    clientId: $clientId,
                    locationId: $locationId,
                    variantId: $i['variant_id'],
                    type: 'opening',
                    qty: (int) $i['quantity'],
                    unitCost: $cost,
                    refType: 'opening',
                    note: 'Opening stock',
                    userId: $userId,
                    supplierId: $i['supplier_id'] ?? $defaultSupplierId,
                ));
            }

            return $movements;
        });
    }

    /* ---------------------------------------------------------------
     |  Adjustments
     | --------------------------------------------------------------- */

    public function approveAdjustment(StockAdjustment $adj, int $userId): StockAdjustment
    {
        return DB::transaction(function () use ($adj, $userId) {
            $adj = StockAdjustment::withoutGlobalScopes()->whereKey($adj->id)->lockForUpdate()->first();

            if ($adj->status !== 'draft') {
                throw new StockException('Only draft adjustments can be approved.');
            }

            foreach ($adj->items()->orderBy('variant_id')->get() as $item) {
                $before = $this->lockedQuantity($adj->location_id, $item->variant_id);

                // stock_count: apply the counted difference (safe if sales happened during counting)
                // manual: move stock to the wanted quantity
                $diff = $adj->reason === 'stock_count'
                    ? (int) $item->difference_qty
                    : (int) $item->qty_after - $before;

                $cost = $item->unit_cost ?? $this->avgCost($adj->location_id, $item->variant_id);

                $item->update([
                    'qty_before'     => $before,
                    'qty_after'      => $before + $diff,
                    'difference_qty' => $diff,
                    'unit_cost'      => $cost,
                ]);

                if ($diff !== 0) {
                    $this->move(
                        clientId: $adj->client_id,
                        locationId: $adj->location_id,
                        variantId: $item->variant_id,
                        type: 'adjustment',
                        qty: $diff,
                        unitCost: (float) $cost,
                        refType: 'stock_adjustments',
                        refId: (string) $adj->id,
                        note: $adj->reason,
                        userId: $userId,
                    );
                }
            }

            $adj->update(['status' => 'approved', 'approved_by' => $userId, 'approved_at' => now()]);

            return $adj;
        });
    }

    /* ---------------------------------------------------------------
     |  Stock checks
     | --------------------------------------------------------------- */

    /**
     * ENDPOINT 1. draft -> counting.
     * Takes every variant that has a stock row in the location (or only the variants chosen
     * when the check was created) and saves the SYSTEM quantity as system_qty.
     */
    public function startCheck(StockCheck $check): StockCheck
    {
        return DB::transaction(function () use ($check) {
            $check = StockCheck::withoutGlobalScopes()->whereKey($check->id)->lockForUpdate()->first();

            if ($check->status !== 'draft') {
                throw new StockException('Only draft stock checks can be started.');
            }

            $selected = $check->items()->pluck('variant_id');

            $stocks = Stock::withoutGlobalScopes()
                ->where('location_id', $check->location_id)
                ->when($selected->isNotEmpty(), fn($q) => $q->whereIn('variant_id', $selected))
                ->pluck('quantity', 'variant_id');

            // chosen variants that have no stock row yet are counted with system_qty = 0
            $ids = $selected->merge($stocks->keys())->unique()->values();

            if ($ids->isEmpty()) {
                throw new StockException('This location has no stock to count.');
            }

            // sorted by SKU so staff see a stable list
            $ordered = Variant::whereIn('id', $ids)->orderBy('sku')->pluck('id');

            // a draft has no counts yet, so the lines are rebuilt from scratch
            $check->items()->delete();

            $now = now();
            $check->items()->insert(
                $ordered->map(fn($variantId) => [
                    'stock_check_id' => $check->id,
                    'variant_id' => $variantId,
                    'system_qty' => (int) ($stocks[$variantId] ?? 0),
                    'counted_qty' => null,
                    'difference_qty' => 0,
                    'note' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all()
            );

            $check->update(['status' => 'counting', 'started_at' => $now]);

            return $check;
        });
    }

    /**
     * ENDPOINT 2. Staff counts are saved and the difference is calculated by the server:
     * difference_qty = counted_qty - system_qty. Can be called many times (partial counting).
     */
    public function saveCounts(StockCheck $check, array $items): void
    {
        DB::transaction(function () use ($check, $items) {
            $check = StockCheck::withoutGlobalScopes()->whereKey($check->id)->lockForUpdate()->first();

            if ($check->status !== 'counting') {
                throw new StockException('Counts can only be saved while the check is in "counting" status.');
            }

            $rows = $check->items()->lockForUpdate()->get()->keyBy('variant_id');

            foreach ($items as $i) {
                $row = $rows[$i['variant_id']]
                    ?? throw new StockException("Variant {$i['variant_id']} is not part of this stock check.");

                $counted = (int) $i['counted_qty'];

                $row->update([
                    'counted_qty' => $counted,
                    'difference_qty' => $counted - (int) $row->system_qty,
                    'note' => $i['note'] ?? $row->note,
                ]);
            }
        });
    }

    /** counting -> completed: differences are posted through an approved 'stock_count' adjustment */
    public function completeCheck(StockCheck $check, int $userId): StockCheck
    {
        return DB::transaction(function () use ($check, $userId) {
            $check = StockCheck::withoutGlobalScopes()->whereKey($check->id)->lockForUpdate()->with('items')->first();

            if ($check->status !== 'counting') {
                throw new StockException('Only a stock check in "counting" status can be completed.');
            }

            $uncounted = $check->items->whereNull('counted_qty')->count();
            if ($uncounted > 0) {
                throw new StockException("{$uncounted} item(s) have not been counted yet.");
            }

            $diffs = $check->items->filter(fn($i) => $i->difference_qty !== 0);

            if ($diffs->isNotEmpty()) {
                $adj = StockAdjustment::create([
                    'client_id' => $check->client_id,
                    'location_id' => $check->location_id,
                    'stock_check_id' => $check->id,
                    'adjustment_no' => CodeGenerator::generate($check->client_id, 'stock_adjustment', 'ADJ'),
                    'reason' => 'stock_count',
                    'status' => 'draft',
                    'note' => "Stock check {$check->check_no}",
                    'created_by' => $userId,
                ]);

                foreach ($diffs as $i) {
                    $adj->items()->create([
                        'variant_id' => $i->variant_id,
                        'qty_before' => $i->system_qty,
                        'qty_after' => $i->counted_qty,
                        'difference_qty' => $i->difference_qty,
                    ]);
                }

                $this->approveAdjustment($adj, $userId);
            }

            $check->update(['status' => 'completed', 'approved_by' => $userId, 'completed_at' => now()]);

            return $check;
        });
    }

    /* ---------------------------------------------------------------
     |  Transfers: pending -> in_transit (stock leaves) -> received (stock arrives)
     | --------------------------------------------------------------- */

    public function shipTransfer(StockTransfer $transfer, int $userId): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $userId) {
            $t = $this->lockTransfer($transfer);

            if ($t->status !== 'pending') {
                throw new StockException('Only pending transfers can be shipped.');
            }

            foreach ($t->items()->orderBy('variant_id')->get() as $item) {
                $this->move(
                    clientId: $t->client_id,
                    locationId: $t->from_location_id,
                    variantId: $item->variant_id,
                    type: 'transfer_out',
                    qty: -$item->quantity,
                    unitCost: $this->avgCost($t->from_location_id, $item->variant_id),
                    refType: 'stock_transfers',
                    refId: (string) $t->id,
                    note: "Transfer {$t->transfer_no}",
                    userId: $userId,
                );
            }

            $t->update(['status' => 'in_transit']);

            return $t;
        });
    }

    public function receiveTransfer(StockTransfer $transfer, int $userId): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $userId) {
            $t = $this->lockTransfer($transfer);

            if ($t->status !== 'in_transit') {
                throw new StockException('Only in-transit transfers can be received.');
            }

            foreach ($t->items()->orderBy('variant_id')->get() as $item) {
                $this->move(
                    clientId: $t->client_id,
                    locationId: $t->to_location_id,
                    variantId: $item->variant_id,
                    type: 'transfer_in',
                    qty: $item->quantity,
                    unitCost: $this->transferCost($t, $item->variant_id),
                    refType: 'stock_transfers',
                    refId: (string) $t->id,
                    note: "Transfer {$t->transfer_no}",
                    userId: $userId,
                );
            }

            $t->update(['status' => 'received', 'received_by' => $userId, 'received_at' => now()]);

            return $t;
        });
    }

    public function cancelTransfer(StockTransfer $transfer, int $userId): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $userId) {
            $t = $this->lockTransfer($transfer);

            if ($t->status === 'in_transit') {
                foreach ($t->items()->orderBy('variant_id')->get() as $item) {
                    $this->move(
                        clientId: $t->client_id,
                        locationId: $t->from_location_id,
                        variantId: $item->variant_id,
                        type: 'transfer_in',
                        qty: $item->quantity,
                        unitCost: $this->transferCost($t, $item->variant_id),
                        refType: 'stock_transfers',
                        refId: (string) $t->id,
                        note: "Transfer {$t->transfer_no} cancelled, stock returned",
                        userId: $userId,
                    );
                }
            } elseif ($t->status !== 'pending') {
                throw new StockException('Only pending or in-transit transfers can be cancelled.');
            }

            $t->update(['status' => 'cancelled']);

            return $t;
        });
    }

    private function lockTransfer(StockTransfer $transfer): StockTransfer
    {
        return StockTransfer::withoutGlobalScopes()->whereKey($transfer->id)->lockForUpdate()->first();
    }

    private function transferCost(StockTransfer $t, string $variantId): float
    {
        return (float) StockMovement::withoutGlobalScopes()
            ->where('reference_type', 'stock_transfers')
            ->where('reference_id', (string) $t->id)
            ->where('variant_id', $variantId)
            ->where('type', 'transfer_out')
            ->value('unit_cost');
    }
}
