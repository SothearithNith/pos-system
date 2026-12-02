<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StockOpeningRequest;
use App\Http\Resources\Api\V1\StockResource;
use App\Models\Stock;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StockController extends Controller
{
    /** GET /stocks?location_id=&variant_id=&low_stock=1&search= */
    public function index(Request $request)
    {
        $stocks = Stock::query()
            ->with(['location', 'variant.product'])
            ->when($request->filled('location_id'), fn($q) => $q->where('location_id', $request->location_id))
            ->when($request->filled('variant_id'), fn($q) => $q->where('variant_id', $request->variant_id))
            ->when($request->boolean('low_stock'), fn($q) => $q->whereColumn('quantity', '<=', 'min_quantity'))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->search;
                $q->whereHas('variant', fn($v) => $v->where('sku', 'like', "%{$s}%")
                    ->orWhere('barcode', 'like', "%{$s}%")
                    ->orWhere('name_en', 'like', "%{$s}%")
                    ->orWhere('name_kh', 'like', "%{$s}%"));
            })
            ->latest('updated_at')
            ->paginate($request->integer('per_page', 15));

        return StockResource::collection($stocks);
    }

    public function show(Stock $stock): StockResource
    {
        return new StockResource($stock->load(['location', 'variant.product']));
    }

    /** PATCH /stocks/{stock}: only the low-stock alert level can be edited */
    public function update(Request $request, Stock $stock): StockResource
    {
        $data = $request->validate(['min_quantity' => ['required', 'integer', 'min:0']]);

        $stock->update($data);

        return new StockResource($stock->load(['location', 'variant.product']));
    }

    /** POST /stocks/opening: first stock for a location */
    public function opening(StockOpeningRequest $request, StockService $service): JsonResponse
    {
        $data = $request->validated();

        $service->opening($request->user()->client_id, $data['location_id'], $data['items'], $request->user()->id);

        $stocks = Stock::with(['location', 'variant.product'])
            ->where('location_id', $data['location_id'])
            ->whereIn('variant_id', collect($data['items'])->pluck('variant_id'))
            ->get();

        return StockResource::collection($stocks)->response()->setStatusCode(201);
    }
}
