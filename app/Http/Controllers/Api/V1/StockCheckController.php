<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\StockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StockCheckRequest;
use App\Http\Resources\Api\V1\StockCheckResource;
use App\Models\Stock;
use App\Models\StockCheck;
use App\Services\CodeGenerator;
use App\Services\StockService;
use App\Support\Rules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StockCheckController extends Controller
{
    private const VARIANT_WITH = ['variant.product', 'variant.color', 'variant.size'];

    public function __construct(private StockService $service) {}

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
        return $this->present($stockCheck);
    }

    /** POST /stock-checks: creates the draft header only */
    public function store(StockCheckRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $check = StockCheck::create([
            'client_id'   => $user->client_id,
            'location_id' => $data['location_id'],
            'check_no'    => CodeGenerator::generate($user->client_id, 'stock_check', 'CHK'),
            'status'      => 'draft',
            'note'        => $data['note'] ?? null,
            'created_by'  => $user->id,
        ]);

        return $this->present($check)->response()->setStatusCode(201);
    }

    /** PUT /stock-checks/{id}: note only */
    public function update(StockCheckRequest $request, StockCheck $stockCheck): StockCheckResource
    {
        if (! in_array($stockCheck->status, ['draft', 'counting'])) {
            throw new StockException('A completed or cancelled stock check cannot be edited.');
        }

        $stockCheck->update($request->safe()->only('note'));

        return $this->present($stockCheck);
    }

    public function destroy(StockCheck $stockCheck): JsonResponse
    {
        if (! in_array($stockCheck->status, ['draft', 'cancelled'])) {
            throw new StockException('Only draft or cancelled stock checks can be deleted.');
        }

        $stockCheck->delete(); // items cascade

        return response()->json(['message' => 'Stock check deleted successfully.']);
    }

    /**
     * ENDPOINT 1: POST /stock-checks/{id}/start
     * Starts the check and returns EVERY variant of the location with its system quantity, in one request.
     */
    public function start(StockCheck $stockCheck): StockCheckResource
    {
        return $this->present($this->service->startCheck($stockCheck));
    }

    /**
     * ENDPOINT 2: PUT /stock-checks/{id}/counts
     * Saves staff counts. Only variants with a difference are stored in stock_check_items.
     * Optional "complete": true posts the differences to stock (needs stock-checks.approve).
     */
    public function saveCounts(Request $request, StockCheck $stockCheck): StockCheckResource
    {
        $data = $request->validate([
            'items'               => ['required', 'array', 'min:1'],
            'items.*.variant_id'  => ['required', 'uuid', Rules::variant($request->user()->client_id), 'distinct'],
            'items.*.counted_qty' => ['required', 'integer', 'min:0'],
            'items.*.note'        => ['nullable', 'string', 'max:255'],
            'complete'            => ['sometimes', 'boolean'],
        ]);

        if ($request->boolean('complete')) {
            abort_unless(
                $request->user()->can('stock-checks.approve'),
                403,
                'User does not have the right permissions.'
            );
        }

        DB::transaction(function () use ($request, $stockCheck, $data) {
            $this->service->saveCounts($stockCheck, $data['items']);

            if ($request->boolean('complete')) {
                $this->service->completeCheck($stockCheck, $request->user()->id);
            }
        });

        return $this->present($stockCheck->fresh());
    }

    /** POST /stock-checks/{id}/complete (same as "complete": true) */
    public function complete(Request $request, StockCheck $stockCheck): StockCheckResource
    {
        return $this->present($this->service->completeCheck($stockCheck, $request->user()->id));
    }

    public function cancel(StockCheck $stockCheck): StockCheckResource
    {
        if (! in_array($stockCheck->status, ['draft', 'counting'])) {
            throw new StockException('Only draft or counting stock checks can be cancelled.');
        }

        $stockCheck->update(['status' => 'cancelled']);

        return $this->present($stockCheck);
    }

    /**
     * draft / counting: every variant of the location (live from `stocks`), with any saved difference merged in.
     * completed / cancelled: only the stored difference rows.
     */
    private function present(StockCheck $check): StockCheckResource
    {
        $check->load('location');

        $stored = $check->items()->with(self::VARIANT_WITH)->get()->keyBy('variant_id');

        $lines = $check->status === 'counting'
            ? $this->liveLines($check, $stored)
            : $this->storedLines($stored);

        $check->loadCount('items');
        $check->setAttribute('lines', $lines);

        return new StockCheckResource($check);
    }

    private function liveLines(StockCheck $check, Collection $stored): Collection
    {
        $stocks = Stock::with(self::VARIANT_WITH)
            ->where('location_id', $check->location_id)
            ->get();

        $lines = $stocks->map(function ($stock) use ($stored) {
            $row = $stored->get($stock->variant_id);

            return [
                'variant'        => $stock->variant,
                'system_qty'     => $row?->system_qty ?? $stock->quantity,
                'counted_qty'    => $row?->counted_qty,
                'difference_qty' => $row?->difference_qty ?? 0,
                'note'           => $row?->note,
                'min_quantity'   => $stock->min_quantity,
                'avg_cost'       => $stock->avg_cost,
            ];
        });

        // counted variants that have no stock row (system 0)
        $extra = $stored->reject(fn($row) => $stocks->contains('variant_id', $row->variant_id))
            ->map(fn($row) => $this->storedLine($row));

        return $lines->concat($extra)->sortBy(fn($l) => $l['variant']->sku)->values();
    }

    private function storedLines(Collection $stored): Collection
    {
        return $stored->map(fn($row) => $this->storedLine($row))
            ->sortBy(fn($l) => $l['variant']->sku)->values();
    }

    private function storedLine($row): array
    {
        return [
            'variant'        => $row->variant,
            'system_qty'     => $row->system_qty,
            'counted_qty'    => $row->counted_qty,
            'difference_qty' => $row->difference_qty,
            'note'           => $row->note,
            'min_quantity'   => null,
            'avg_cost'       => null,
        ];
    }
}
