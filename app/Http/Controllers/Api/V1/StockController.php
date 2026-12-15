<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\StockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StockOpeningRequest;
use App\Http\Resources\Api\V1\StockResource;
use App\Http\Resources\Api\V1\VariantResource;
use App\Models\Category;
use App\Models\Stock;
use App\Services\ImageUploadService;
use App\Services\StockLookup;
use App\Services\StockService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class StockController extends Controller
{
    private const GROUPS = ['location', 'product', 'category', 'variant', 'none'];

    /**
     * GET /stocks?location_id=&variant_id=&category_id=&level=low|out&low_stock=1&search=
     *            &group_by=location|product|category|variant|none
     *
     * Rows are sorted by the group first, then product name, then variant.
     * The page comes back grouped (default: product). Use group_by=none for the flat list.
     * category_id includes the category's subcategories.
     */
    public function index(Request $request, StockLookup $lookup)
    {
        $groupBy = $request->query('group_by', 'product');
        abort_unless(in_array($groupBy, self::GROUPS, true), 422, 'Invalid group_by.');

        $query = $this->filtered($request)->with(['location', 'variant.product.category.parent']);

        // sort by the group first so a group's rows stay together (and on the same page where possible)
        match ($groupBy) {
            'location' => $query->orderBy(
                DB::table('stock_locations')->select('name_en')->whereColumn('stock_locations.id', 'stocks.location_id')
            ),
            'category' => $query->orderBy(
                DB::table('variants')
                    ->join('products', 'products.id', '=', 'variants.product_id')
                    ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
                    ->select('categories.name_en')
                    ->whereColumn('variants.id', 'stocks.variant_id')
            ),
            default => null,
        };

        // then product name -> variant (what the web page does)
        $lookup->orderByProduct($query)->latest('updated_at');

        $stocks = $query->paginate($request->integer('per_page', 15));

        return $groupBy === 'none'
            ? StockResource::collection($stocks)
            : $this->grouped($stocks, $request, $groupBy);
    }

    /** GET /stocks/summary?location_id=: the numbers of the web tiles */
    public function summary(Request $request): JsonResponse
    {
        $base = fn() => $this->scoped($request)
            ->when($request->filled('location_id'), fn($q) => $q->where('location_id', $request->location_id));

        return response()->json(['data' => [
            'items' => $base()->count(),
            'units' => (int) $base()->sum('quantity'),
            'low' => $base()->whereColumn('quantity', '<=', 'min_quantity')->where('quantity', '>', 0)->count(),
            'out' => $base()->where('quantity', '<=', 0)->count(),
            'value' => round((float) $base()->sum(DB::raw('quantity * avg_cost')), 2),
        ]]);
    }

    public function show(Request $request, Stock $stock): StockResource
    {
        $this->own($request, $stock);

        return new StockResource($stock->load(['location', 'variant.product.category.parent']));
    }

    /** PATCH /stocks/{stock}: only the low-stock alert level can be edited */
    public function update(Request $request, Stock $stock): StockResource
    {
        $this->own($request, $stock);
        $data = $request->validate(['min_quantity' => ['required', 'integer', 'min:0']]);

        $stock->update($data);

        return new StockResource($stock->load(['location', 'variant.product.category.parent']));
    }

    /**
     * Opening stock, same flow as the web page:
     *   1) GET /stocks/lookup/products?location_id=&search=            products that still have variants to open
     *   2) GET /stocks/lookup/products/{product}/variants?location_id= the variants of the chosen product
     *   3) POST /stocks/opening                                        send the variants with quantity / unit_cost
     * Variants that already have stock at the location are not offered (use a stock adjustment for them).
     */
    public function lookupProducts(Request $request, StockLookup $lookup): JsonResponse
    {
        $clientId = $this->clientId($request);
        $data = $this->lookupParams($request, $clientId);
        $images = app(ImageUploadService::class);

        $products = $lookup->products($clientId, $data['location_id'], (string) ($data['search'] ?? ''))
            ->map(fn($p) => [
                'id' => $p->id,
                'name_en' => $p->name_en,
                'name_kh' => $p->name_kh,
                'image_url' => $p->image_url ? $images->url($p->image_url) : null,
            ])->values();

        return response()->json(['data' => $products]);
    }

    public function lookupVariants(Request $request, string $product, StockLookup $lookup)
    {
        $clientId = $this->clientId($request);
        $data = $this->lookupParams($request, $clientId);

        $variants = $lookup->variantsOf($clientId, $product, $data['location_id'])
            ->loadMissing(['color', 'size']);

        return VariantResource::collection($variants);
    }

    /**
     * POST /stocks/opening: first stock for a location (same as the web "Save opening stock").
     * Body: location_id, supplier_id (optional, applied to every line), items[]: variant_id, quantity, unit_cost (optional).
     */
    public function opening(StockOpeningRequest $request, StockService $service): JsonResponse
    {
        $data = $request->validated();

        $items = array_map(fn($i) => array_filter([
            'variant_id' => $i['variant_id'],
            'quantity' => (int) $i['quantity'],
            'unit_cost' => ! isset($i['unit_cost']) || $i['unit_cost'] === '' ? null : (float) $i['unit_cost'],
            'supplier_id' => ($data['supplier_id'] ?? null) ?: null,
        ], fn($v) => $v !== null), $data['items']);

        try {
            $service->opening($request->user()->client_id, $data['location_id'], $items, $request->user()->id);
        } catch (StockException $e) {
            return response()->json(['status' => 422, 'message' => $e->getMessage(), 'errors' => (object) []], 422);
        }

        $stocks = Stock::with(['location', 'variant.product.category.parent'])
            ->where('location_id', $data['location_id'])
            ->whereIn('variant_id', collect($data['items'])->pluck('variant_id'))
            ->get();

        return StockResource::collection($stocks)->response()->setStatusCode(201);
    }

    /* ---------------------------------------------------------------- */

    /** Same scope as the web page: a client sees its own stock (through the location when stock has no client_id). */
    private function scoped(Request $request): Builder
    {
        $clientId = $request->user()?->client_id;

        if (! $clientId) {
            return Stock::withoutGlobalScopes();
        }

        $query = Stock::query();

        return Schema::hasColumn((new Stock)->getTable(), 'client_id')
            ? $query->where('client_id', $clientId)
            : $query->whereHas('location', fn($l) => $l->where('client_id', $clientId));
    }

    private function own(Request $request, Stock $stock): void
    {
        abort_unless($this->scoped($request)->whereKey($stock->getKey())->exists(), 404);
    }

    private function filtered(Request $request): Builder
    {
        return $this->scoped($request)
            ->when($request->filled('location_id'), fn($q) => $q->where('location_id', $request->location_id))
            ->when($request->filled('variant_id'), fn($q) => $q->where('variant_id', $request->variant_id))
            ->when($request->filled('category_id'), function ($q) use ($request) {
                $ids = $this->categoryTreeIds((int) $request->category_id);
                $q->whereHas('variant.product', fn($p) => $p->whereIn('category_id', $ids));
            })
            ->when($request->boolean('low_stock') || $request->query('level') === 'low', fn($q) => $q
                ->whereColumn('quantity', '<=', 'min_quantity')->where('quantity', '>', 0))
            ->when($request->query('level') === 'out', fn($q) => $q->where('quantity', '<=', 0))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->search;
                $q->whereHas('variant', fn($v) => $v->where(fn($w) => $w
                    ->where('sku', 'like', "%{$s}%")
                    ->orWhere('barcode', 'like', "%{$s}%")
                    ->orWhere('name_en', 'like', "%{$s}%")
                    ->orWhere('name_kh', 'like', "%{$s}%")
                    ->orWhereHas('product', fn($p) => $p->where('name_en', 'like', "%{$s}%"))));
            });
    }

    /** the category and all of its descendants */
    private function categoryTreeIds(int $id): array
    {
        $ids = [$id];
        $level = [$id];

        while ($level) {
            $level = array_diff(
                Category::whereIn('parent_id', $level)->pluck('id')->all(),
                $ids, // guards against a bad parent_id loop
            );
            $ids = array_merge($ids, $level);
        }

        return $ids;
    }

    /** The page as groups; links / meta stay the standard paginated ones. */
    private function grouped($stocks, Request $request, string $by): JsonResponse
    {
        $payload = StockResource::collection($stocks)->response($request)->getData(true);

        // [group key, group info] for one stock row
        $describe = fn(array $r) => match ($by) {
            'location' => [$r['location_id'], $r['location']],
            'category' => [
                $r['product']['category']['id'] ?? '',
                $r['product']['category'] ?? ['id' => null, 'name_en' => 'Uncategorized', 'name_kh' => null],
            ],
            'variant'  => [$r['variant_id'], $r['variant']],
            default    => [$r['product_id'] ?? '', $r['product']],
        };

        $payload['data'] = collect($payload['data'])
            ->groupBy(fn($row) => (string) $describe($row)[0])
            ->map(fn($rows) => [
                $by              => $describe($rows->first())[1],
                'variants_count' => $rows->pluck('variant_id')->unique()->count(),
                'units'          => $rows->sum('quantity'),
                'value'          => round($rows->sum('stock_value'), 2),
                'alerts'         => $rows->filter(fn($r) => $r['quantity'] <= $r['min_quantity'])->count(),
                'items'          => $rows->values(),
            ])->values();

        return response()->json($payload);
    }

    private function clientId(Request $request): int
    {
        return (int) ($request->user()->client_id ?? abort(403, 'Only a client user can add opening stock.'));
    }

    /** opening stock is per location, so location_id is required for the lookups */
    private function lookupParams(Request $request, int $clientId): array
    {
        return $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'location_id' => ['required', Rule::exists('stock_locations', 'id')->where('client_id', $clientId)],
        ]);
    }
}
