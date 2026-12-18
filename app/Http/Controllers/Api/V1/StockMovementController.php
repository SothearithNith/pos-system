<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\StockMovementResource;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class StockMovementController extends Controller
{
    public const OUT_TYPES = [
        'out',
        'sale',
        'transfer_out',
        'adjustment_out',
        'damage',
        'return_out',
        'purchase_return',
    ];

    private const RELATIONS = [
        'location',
        'variant.product',
        'variant.color',
        'variant.size',
        'supplier',
    ];

    /** GET /stock-movements */
    public function index(Request $request)
    {
        $movements = $this->filtered($request)
            ->with(self::RELATIONS)
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 15));

        $this->attachReferenceLabels($movements->getCollection());

        return StockMovementResource::collection($movements);
    }

    /** GET /stock-movements/summary */
    public function summary(Request $request): JsonResponse
    {
        $base = fn() => $this->scoped($request)
            ->when($request->filled('location_id'), fn($q) => $q->where('location_id', $request->location_id))
            ->when($request->filled('from'), fn($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn($q) => $q->whereDate('created_at', '<=', $request->to));

        $counts = $base()
            ->selectRaw('type, count(*) as total')
            ->groupBy('type')
            ->orderBy('type')
            ->pluck('total', 'type');

        $inQty = (float) $base()
            ->where('quantity', '>', 0)
            ->whereNotIn('type', self::OUT_TYPES)
            ->sum('quantity');

        $outQty = (float) $base()
            ->where(fn($w) => $w->where('quantity', '<', 0)->orWhereIn('type', self::OUT_TYPES))
            ->sum(DB::raw('ABS(quantity)'));

        return response()->json(['data' => [
            'total' => $counts->sum(),
            'in_qty' => $inQty,
            'out_qty' => $outQty,
            'net_qty' => $inQty - $outQty,
            'counts_by_type' => $counts,
        ]]);
    }

    /** GET /stock-movements/{stockMovement} */
    public function show(Request $request, StockMovement $stockMovement): StockMovementResource
    {
        abort_unless($this->scoped($request)->whereKey($stockMovement->getKey())->exists(), 404);

        $stockMovement->load(self::RELATIONS);
        $this->attachReferenceLabels(collect([$stockMovement]));

        return new StockMovementResource($stockMovement);
    }

    /* ---------------------------------------------------------------- */

    private function scoped(Request $request): Builder
    {
        $clientId = $request->user()?->client_id;

        if (! $clientId) {
            return StockMovement::withoutGlobalScopes();
        }

        return Schema::hasColumn((new StockMovement)->getTable(), 'client_id')
            ? StockMovement::query()->where('client_id', $clientId)
            : StockMovement::query()->whereHas('location', fn($l) => $l->where('client_id', $clientId));
    }

    private function filtered(Request $request): Builder
    {
        $like = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        return $this->scoped($request)
            ->when($request->filled('supplier_id'), fn($q) => $q->where('supplier_id', $request->supplier_id))
            ->when($request->filled('location_id'), fn($q) => $q->where('location_id', $request->location_id))
            ->when($request->filled('variant_id'), fn($q) => $q->where('variant_id', $request->variant_id))
            ->when($request->filled('product_id'), fn($q) => $q->whereHas('variant', fn($v) => $v->where('product_id', $request->product_id)))
            ->when($request->filled('type'), fn($q) => $q->where('type', $request->type))
            ->when($request->filled('reference_type'), fn($q) => $q->where('reference_type', $request->reference_type))
            ->when($request->filled('reference_id'), fn($q) => $q->where('reference_id', $request->reference_id))
            ->when($request->filled('from'), fn($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn($q) => $q->whereDate('created_at', '<=', $request->to))
            ->when($request->filled('search'), function ($q) use ($request, $like) {
                $term = '%' . trim($request->search) . '%';
                $q->where(fn($w) => $w
                    ->where('note', $like, $term)
                    ->orWhereHas('variant', fn($v) => $v->where(fn($vw) => $vw
                        ->where('sku', $like, $term)
                        ->orWhere('barcode', $like, $term)
                        ->orWhere('name_en', $like, $term)
                        ->orWhere('name_kh', $like, $term)
                        ->orWhereHas('product', fn($p) => $p
                            ->where('name_en', $like, $term)
                            ->orWhere('name_kh', $like, $term)))));
            });
    }

    private function attachReferenceLabels(Collection $movements): void
    {
        if ($movements->isEmpty()) {
            return;
        }

        $purchaseTypes = [Purchase::class, (new Purchase)->getMorphClass(), 'purchase', 'purchases'];
        $saleTypes = [Sale::class, (new Sale)->getMorphClass(), 'sale', 'sales'];

        $purchaseIds = $movements
            ->filter(fn($m) => in_array($m->reference_type, $purchaseTypes, true))
            ->pluck('reference_id')->filter()->unique();

        $saleIds = $movements
            ->filter(fn($m) => in_array($m->reference_type, $saleTypes, true))
            ->pluck('reference_id')->filter()->unique();

        $purchaseNos = $purchaseIds->isNotEmpty()
            ? Purchase::withoutGlobalScopes()->whereIn('id', $purchaseIds)->pluck('purchase_no', 'id')
            : collect();

        $saleNos = $saleIds->isNotEmpty()
            ? Sale::withoutGlobalScopes()->whereIn('id', $saleIds)->pluck('invoice_no', 'id')
            : collect();

        foreach ($movements as $m) {
            if (! $m->reference_type) {
                $m->reference_label = null;
                continue;
            }

            if (in_array($m->reference_type, $purchaseTypes, true) && isset($purchaseNos[$m->reference_id])) {
                $m->reference_label = $purchaseNos[$m->reference_id];
            } elseif (in_array($m->reference_type, $saleTypes, true) && isset($saleNos[$m->reference_id])) {
                $m->reference_label = $saleNos[$m->reference_id];
            } else {
                $m->reference_label = Str::headline(class_basename($m->reference_type))
                    . ($m->reference_id ? ' #' . $m->reference_id : '');
            }
        }
    }
}
