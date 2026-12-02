<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Stock;
use App\Models\StockAdjustment;
use App\Models\StockLocation;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\User;
use App\Models\Variant;
use App\Services\CodeGenerator;
use App\Services\StockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StockSeeder extends Seeder
{
    public function run(StockService $stock): void
    {
        foreach (Client::all() as $client) {
            // safe to run twice
            $already = StockMovement::withoutGlobalScopes()->where('client_id', $client->id)->exists();
            if ($already) {
                $this->command?->info("Client {$client->id}: stock already seeded, skipped.");
                continue;
            }

            // adjust if your variants/products are linked to clients differently
            $variants = Variant::whereHas('product', fn($q) => $q->where('client_id', $client->id))
                ->where('is_active', true)
                ->get();

            if ($variants->isEmpty()) {
                $this->command?->warn("Client {$client->id}: no variants, skipped.");
                continue;
            }

            DB::transaction(function () use ($client, $variants, $stock) {
                $userId = User::where('client_id', $client->id)->value('id');

                /* ---- locations (stock_locations is done; create a default only if missing) ---- */
                $locations = StockLocation::withoutGlobalScopes()
                    ->where('client_id', $client->id)->where('is_active', true)
                    ->orderByDesc('is_default')->get();

                if ($locations->isEmpty()) {
                    $locations = collect([StockLocation::withoutGlobalScopes()->create([
                        'client_id' => $client->id,
                        'name_en' => 'Main Store',
                        'name_kh' => 'ហាងធំ',
                        'code' => 'MAIN',
                        'is_default' => true,
                        'is_active' => true,
                    ])]);
                }

                $main = $locations->first();

                /* ---- opening stock: main store is well stocked, other locations lightly ---- */
                foreach ($locations as $location) {
                    $items = $variants->map(fn($v) => [
                        'variant_id' => $v->id,
                        'quantity'   => $location->id === $main->id ? random_int(20, 100) : random_int(0, 30),
                        'unit_cost'  => $v->cost_price,
                    ])->filter(fn($i) => $i['quantity'] > 0)->values()->all();

                    $stock->opening($client->id, $location->id, $items, $userId);
                }

                // low-stock alert level for everything
                Stock::withoutGlobalScopes()->where('client_id', $client->id)->update(['min_quantity' => 5]);

                /* ---- users may work in every location of their client ---- */
                User::where('client_id', $client->id)->get()->each(function (User $user) use ($locations, $main) {
                    $user->locations()->syncWithoutDetaching($locations->pluck('id')->all());

                    if (! $user->default_location_id) {
                        $user->forceFill(['default_location_id' => $main->id])->save();
                    }
                });

                /* ---- demo documents (drafts, nothing moves until approve / ship) ---- */
                $adjustment = StockAdjustment::create([
                    'client_id'     => $client->id,
                    'location_id'   => $main->id,
                    'adjustment_no' => CodeGenerator::generate($client->id, 'stock_adjustment', 'ADJ'),
                    'reason'        => 'damaged',
                    'status'        => 'draft',
                    'note'          => 'Demo: damaged during delivery',
                    'created_by'    => $userId,
                ]);

                foreach ($variants->take(2) as $v) {
                    $before = $stock->quantity($main->id, $v->id);
                    $adjustment->items()->create([
                        'variant_id'     => $v->id,
                        'qty_before'     => $before,
                        'qty_after'      => max($before - 2, 0),
                        'difference_qty' => max($before - 2, 0) - $before,
                    ]);
                }

                $second = $locations->skip(1)->first();

                if ($second) {
                    $transfer = StockTransfer::create([
                        'client_id'        => $client->id,
                        'transfer_no'      => CodeGenerator::generate($client->id, 'stock_transfer', 'TRF'),
                        'from_location_id' => $main->id,
                        'to_location_id'   => $second->id,
                        'status'           => 'pending',
                        'note'             => 'Demo: restock second location',
                        'created_by'       => $userId,
                    ]);

                    foreach ($variants->take(3) as $v) {
                        $transfer->items()->create(['variant_id' => $v->id, 'quantity' => 5]);
                    }
                }
            });

            $this->command?->info("Client {$client->id}: stock seeded.");
        }
    }
}
