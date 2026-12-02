<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\StockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StockAdjustmentRequest;
use App\Http\Resources\Api\V1\StockAdjustmentResource;
use App\Models\StockAdjustment;
use App\Services\CodeGenerator;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockAdjustmentController extends Controller
{
    public function __construct(private StockService $stock) {}

    public function index(Request $request)
    {
        $adjustments = StockAdjustment::query()
            ->with('location')
            ->withCount('items')
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
            ->when($request->filled('reason'), fn($q) => $q->where('reason', $request->reason))
            ->when($request->filled('location_id'), fn($q) => $q->where('location_id', $request->location_id))
            ->when($request->filled('search'), fn($q) => $q->where('adjustment_no', 'like', "%{$request->search}%"))
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return StockAdjustmentResource::collection($adjustments);
    }

    public function show(StockAdjustment $stockAdjustment): StockAdjustmentResource
    {
        return new StockAdjustmentResource($stockAdjustment->load(['location', 'items.variant']));
    }

    public function store(StockAdjustmentRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $adjustment = DB::transaction(function () use ($data, $user) {
            $adjustment = StockAdjustment::create([
                'client_id'     => $user->client_id,
                'location_id'   => $data['location_id'],
                'adjustment_no' => CodeGenerator::generate($user->client_id, 'stock_adjustment', 'ADJ'),
                'reason'        => $data['reason'],
                'status'        => 'draft',
                'note'          => $data['note'] ?? null,
                'created_by'    => $user->id,
            ]);

            $this->saveItems($adjustment, $data['items']);

            return $adjustment;
        });

        return (new StockAdjustmentResource($adjustment->load(['location', 'items.variant'])))
            ->response()->setStatusCode(201);
    }

    public function update(StockAdjustmentRequest $request, StockAdjustment $stockAdjustment): StockAdjustmentResource
    {
        $this->ensureDraft($stockAdjustment);

        $data = $request->validated();

        DB::transaction(function () use ($data, $stockAdjustment) {
            $stockAdjustment->update(collect($data)->only(['location_id', 'reason', 'note'])->all());

            if (isset($data['items'])) {
                $stockAdjustment->items()->delete();
                $this->saveItems($stockAdjustment, $data['items']);
            }
        });

        return new StockAdjustmentResource($stockAdjustment->load(['location', 'items.variant']));
    }

    public function destroy(StockAdjustment $stockAdjustment): JsonResponse
    {
        if (! in_array($stockAdjustment->status, ['draft', 'cancelled'])) {
            throw new StockException('An approved adjustment cannot be deleted.');
        }

        $stockAdjustment->delete();

        return response()->json(['message' => 'Stock adjustment deleted successfully.']);
    }

    /** POST /stock-adjustments/{id}/approve: stock changes here */
    public function approve(Request $request, StockAdjustment $stockAdjustment): StockAdjustmentResource
    {
        $adjustment = $this->stock->approveAdjustment($stockAdjustment, $request->user()->id);

        return new StockAdjustmentResource($adjustment->load(['location', 'items.variant']));
    }

    public function cancel(StockAdjustment $stockAdjustment): StockAdjustmentResource
    {
        $this->ensureDraft($stockAdjustment);

        $stockAdjustment->update(['status' => 'cancelled']);

        return new StockAdjustmentResource($stockAdjustment->load('location'));
    }

    private function ensureDraft(StockAdjustment $adjustment): void
    {
        if ($adjustment->status !== 'draft') {
            throw new StockException('Only draft adjustments can be changed.');
        }
    }

    /** Draft snapshot only; the real before/after is recalculated on approve. */
    private function saveItems(StockAdjustment $adjustment, array $items): void
    {
        foreach ($items as $i) {
            $before = $this->stock->quantity($adjustment->location_id, $i['variant_id']);

            $adjustment->items()->create([
                'variant_id'     => $i['variant_id'],
                'qty_before'     => $before,
                'qty_after'      => $i['qty_after'],
                'difference_qty' => $i['qty_after'] - $before,
                'unit_cost'      => $i['unit_cost'] ?? null,
                'note'           => $i['note'] ?? null,
            ]);
        }
    }
}
