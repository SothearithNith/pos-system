<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\StockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StockCheckRequest;
use App\Http\Resources\Api\V1\StockCheckResource;
use App\Models\StockCheck;
use App\Services\CodeGenerator;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockCheckController extends Controller
{
    public function index(Request $request)
    {
        $checks = StockCheck::query()
            ->with('location')
            ->withCount('items')
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
            ->when($request->filled('location_id'), fn($q) => $q->where('location_id', $request->location_id))
            ->when($request->filled('search'), fn($q) => $q->where('check_no', 'like', "%{$request->search}%"))
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return StockCheckResource::collection($checks);
    }

    public function show(StockCheck $stockCheck): StockCheckResource
    {
        return new StockCheckResource($stockCheck->load(['location', 'items.variant']));
    }

    public function store(StockCheckRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $check = DB::transaction(function () use ($data, $user) {
            $check = StockCheck::create([
                'client_id'   => $user->client_id,
                'location_id' => $data['location_id'],
                'check_no'    => CodeGenerator::generate($user->client_id, 'stock_check', 'CHK'),
                'status'      => 'draft',
                'note'        => $data['note'] ?? null,
                'created_by'  => $user->id,
            ]);

            foreach ($data['variant_ids'] ?? [] as $variantId) {
                $check->items()->create(['variant_id' => $variantId]);
            }

            return $check;
        });

        return (new StockCheckResource($check->load(['location', 'items.variant'])))
            ->response()->setStatusCode(201);
    }

    /** PUT /stock-checks/{id}: note only */
    public function update(StockCheckRequest $request, StockCheck $stockCheck): StockCheckResource
    {
        if (! in_array($stockCheck->status, ['draft', 'counting'])) {
            throw new StockException('A completed or cancelled stock check cannot be edited.');
        }

        $stockCheck->update($request->safe()->only('note'));

        return new StockCheckResource($stockCheck->load(['location', 'items.variant']));
    }

    public function destroy(StockCheck $stockCheck): JsonResponse
    {
        if (! in_array($stockCheck->status, ['draft', 'cancelled'])) {
            throw new StockException('Only draft or cancelled stock checks can be deleted.');
        }

        $stockCheck->delete(); // items cascade

        return response()->json(['message' => 'Stock check deleted successfully.']);
    }

    /** POST /stock-checks/{id}/start */
    public function start(StockCheck $stockCheck, StockService $service): StockCheckResource
    {
        $check = $service->startCheck($stockCheck);

        return new StockCheckResource($check->load(['location', 'items.variant']));
    }

    /** PUT /stock-checks/{id}/counts */
    public function saveCounts(Request $request, StockCheck $stockCheck, StockService $service): StockCheckResource
    {
        $data = $request->validate([
            'items'               => ['required', 'array', 'min:1'],
            'items.*.variant_id'  => ['required', 'uuid', 'distinct'],
            'items.*.counted_qty' => ['required', 'integer', 'min:0'],
            'items.*.note'        => ['nullable', 'string', 'max:255'],
        ]);

        $service->saveCounts($stockCheck, $data['items']);

        return new StockCheckResource($stockCheck->fresh()->load(['location', 'items.variant']));
    }

    /** POST /stock-checks/{id}/complete */
    public function complete(Request $request, StockCheck $stockCheck, StockService $service): StockCheckResource
    {
        $check = $service->completeCheck($stockCheck, $request->user()->id);

        return new StockCheckResource($check->load(['location', 'items.variant']));
    }

    /** POST /stock-checks/{id}/cancel */
    public function cancel(StockCheck $stockCheck): StockCheckResource
    {
        if (! in_array($stockCheck->status, ['draft', 'counting'])) {
            throw new StockException('Only draft or counting stock checks can be cancelled.');
        }

        $stockCheck->update(['status' => 'cancelled']);

        return new StockCheckResource($stockCheck->load('location'));
    }
}
