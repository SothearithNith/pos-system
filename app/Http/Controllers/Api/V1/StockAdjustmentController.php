<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\StockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StockAdjustmentRequest;
use App\Http\Resources\Api\V1\StockAdjustmentResource;
use App\Models\StockAdjustment;
use App\Services\CodeGenerator;
use App\Services\StockAdjustmentTelegramMessage;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockAdjustmentController extends Controller
{
    private const DETAIL_WITH = ['location', 'items.variant.product', 'items.variant.color', 'items.variant.size'];

    public function __construct(private StockService $stock) {}

    /** GET ?status=&reason=&location_id=&search=&from=Y-m-d&to=Y-m-d&per_page= */
    public function index(Request $request)
    {
        $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        // same date as the web list: approved_at, else created_at
        $date = 'DATE(COALESCE(approved_at, created_at))';
        $term = '%' . addcslashes((string) $request->search, '%_\\') . '%';

        $scoped = StockAdjustment::query()
            ->when($request->filled('reason'), fn($q) => $q->where('reason', $request->reason))
            ->when($request->filled('location_id'), fn($q) => $q->where('location_id', $request->location_id))
            ->when($request->filled('from'), fn($q) => $q->whereRaw("{$date} >= ?", [$request->from]))
            ->when($request->filled('to'), fn($q) => $q->whereRaw("{$date} <= ?", [$request->to]));

        $counts = (clone $scoped)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $adjustments = $scoped
            ->with('location')
            ->withCount('items')
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
            ->when($request->filled('search'), fn($q) => $q->where(fn($q) => $q
                ->where('adjustment_no', 'like', $term)
                ->orWhere('note', 'like', $term)))
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return StockAdjustmentResource::collection($adjustments)->additional([
            'status_counts' => [
                'all' => (int) $counts->sum(),
                'draft' => (int) ($counts['draft'] ?? 0),
                'approved' => (int) ($counts['approved'] ?? 0),
                'cancelled' => (int) ($counts['cancelled'] ?? 0),
            ],
        ]);
    }

    public function show(StockAdjustment $stockAdjustment): StockAdjustmentResource
    {
        return $this->present($stockAdjustment);
    }

    public function store(StockAdjustmentRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $adjustment = DB::transaction(function () use ($data, $user) {
            $adjustment = StockAdjustment::create([
                'client_id' => $user->client_id,
                'location_id' => $data['location_id'],
                'adjustment_no' => CodeGenerator::generate($user->client_id, 'stock_adjustment', 'ADJ'),
                'reason' => $data['reason'],
                'status' => 'draft',
                'note' => $data['note'] ?? null,
                'created_by' => $user->id,
            ]);

            $this->saveItems($adjustment, $data['items']);
            $this->ensureSomethingChanges($adjustment);
            StockAdjustmentTelegramMessage::send($adjustment,   'created');
            return $adjustment;
        });

        return $this->present($adjustment)->response()->setStatusCode(201);
    }

    public function update(StockAdjustmentRequest $request, StockAdjustment $stockAdjustment): StockAdjustmentResource
    {
        $data = $request->validated();
        DB::transaction(function () use ($data, $stockAdjustment) {
            $adjustment = $this->lockDraft($stockAdjustment);
            $oldLocation = $adjustment->location_id;
            $adjustment->update(collect($data)->only(['location_id', 'reason', 'note'])->all());
            $items = $data['items'] ?? null;
            if ($items === null && $adjustment->location_id != $oldLocation) {
                $items = $adjustment->items()->get(['variant_id', 'qty_after', 'unit_cost', 'note'])->toArray();
            }

            if ($items !== null) {
                $adjustment->items()->delete();
                $this->saveItems($adjustment, $items);
                $this->ensureSomethingChanges($adjustment);
            }
        });

        StockAdjustmentTelegramMessage::send($stockAdjustment,   'updated');
        return $this->present($stockAdjustment->fresh());
    }

    public function destroy(StockAdjustment $stockAdjustment): JsonResponse
    {
        if (! in_array($stockAdjustment->status, ['draft', 'cancelled'], true)) {
            throw new StockException('An approved adjustment cannot be deleted.');
        }

        $stockAdjustment->delete();

        StockAdjustmentTelegramMessage::send($stockAdjustment,   'deleted');
        return response()->json(['message' => 'Stock adjustment deleted successfully.']);
    }

    /** POST /stock-adjustments/{id}/approve: stock changes here */
    public function approve(Request $request, StockAdjustment $stockAdjustment): StockAdjustmentResource
    {$app= $this->stock->approveAdjustment($stockAdjustment, $request->user()->id);
        StockAdjustmentTelegramMessage::send($stockAdjustment, 'approved');
        return $this->present($app);
    }

    public function cancel(StockAdjustment $stockAdjustment): StockAdjustmentResource
    {
        DB::transaction(fn() => $this->lockDraft($stockAdjustment)->update(['status' => 'cancelled']));
        StockAdjustmentTelegramMessage::send($stockAdjustment,   'cancelled');
        return $this->present($stockAdjustment->fresh());
    }

    private function present(StockAdjustment $adjustment): StockAdjustmentResource
    {
        return new StockAdjustmentResource($adjustment->load(self::DETAIL_WITH)->loadCount('items'));
    }

    private function lockDraft(StockAdjustment $adjustment): StockAdjustment
    {
        $locked = StockAdjustment::whereKey($adjustment->getKey())->lockForUpdate()->firstOrFail();

        if ($locked->status !== 'draft') {
            throw new StockException('Only draft adjustments can be changed.');
        }

        return $locked;
    }

    private function ensureSomethingChanges(StockAdjustment $adjustment): void
    {
        if (! $adjustment->items()->where('difference_qty', '!=', 0)->exists()) {
            throw ValidationException::withMessages([
                'items' => 'Change at least one quantity, or the adjustment would do nothing.',
            ]);
        }
    }

    /** Draft snapshot only; the real before/after is recalculated on approve. */
    private function saveItems(StockAdjustment $adjustment, array $items): void
    {
        foreach ($items as $i) {
            $before = $this->stock->quantity($adjustment->location_id, $i['variant_id']);

            $adjustment->items()->create([
                'variant_id' => $i['variant_id'],
                'qty_before' => $before,
                'qty_after' => $i['qty_after'],
                'difference_qty' => $i['qty_after'] - $before,
                'unit_cost' => $i['unit_cost'] ?? null,
                'note' => $i['note'] ?? null,
            ]);
        }
    }
}
