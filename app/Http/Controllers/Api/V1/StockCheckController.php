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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockCheckController extends Controller
{
    private const WITH = [
        'location',
        'items.variant.product',
        'items.variant.color',
        'items.variant.size',
    ];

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

    /** POST /stock-checks: creates the empty header (draft) */
    public function store(StockCheckRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $check = DB::transaction(function () use ($data, $user) {
            $check = StockCheck::create([
                'client_id' => $user->client_id,
                'location_id' => $data['location_id'],
                'check_no' => CodeGenerator::generate($user->client_id, 'stock_check', 'CHK'),
                'status' => 'draft',
                'note' => $data['note'] ?? null,
                'created_by' => $user->id,
            ]);

            // optional: count only these variants. Leave out to count the whole location.
            foreach ($data['variant_ids'] ?? [] as $variantId) {
                $check->items()->create(['variant_id' => $variantId]);
            }

            return $check;
        });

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
     * Gets every variant in the location with full detail and saves the system quantity.
     */
    public function start(StockCheck $stockCheck): StockCheckResource
    {
        $check = $this->service->startCheck($stockCheck);

        return $this->present($check);
    }

    /**
     * ENDPOINT 2: PUT /stock-checks/{id}/counts
     * Staff counts are saved and difference_qty is calculated by the server.
     * Optional "complete": true posts the differences to stock (needs stock-checks.approve).
     */
    public function saveCounts(Request $request, StockCheck $stockCheck): StockCheckResource
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.variant_id' => ['required', 'uuid', 'distinct'],
            'items.*.counted_qty' => ['required', 'integer', 'min:0'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
            'complete' => ['sometimes', 'boolean'],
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

    /** POST /stock-checks/{id}/complete (optional: same as "complete": true above) */
    public function complete(Request $request, StockCheck $stockCheck): StockCheckResource
    {
        $check = $this->service->completeCheck($stockCheck, $request->user()->id);

        return $this->present($check);
    }

    public function cancel(StockCheck $stockCheck): StockCheckResource
    {
        if (! in_array($stockCheck->status, ['draft', 'counting'])) {
            throw new StockException('Only draft or counting stock checks can be cancelled.');
        }

        $stockCheck->update(['status' => 'cancelled']);

        return $this->present($stockCheck);
    }

    /** Loads the check with full variant detail and attaches the live stock values. */
    private function present(StockCheck $check): StockCheckResource
    {
        $check->load(self::WITH);

        $stocks = Stock::where('location_id', $check->location_id)->get()->keyBy('variant_id');

        $check->items->each(function ($item) use ($stocks) {
            $stock = $stocks->get($item->variant_id);

            $item->setAttribute('current_qty', $stock?->quantity);
            $item->setAttribute('min_quantity', $stock?->min_quantity);
            $item->setAttribute('avg_cost', $stock?->avg_cost);
        });

        return new StockCheckResource($check);
    }
}
