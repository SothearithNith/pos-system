<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\StockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StockCheckRequest;
use App\Http\Resources\Api\V1\StockCheckResource;
use App\Models\Stock;
use App\Models\StockCheck;
use App\Services\CodeGenerator;
use App\Services\StockCheckTelegramMessage;
use App\Services\StockService;
use App\Support\Rules;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StockCheckController extends Controller
{
    private const VARIANT_WITH = ['variant.product.category', 'variant.color', 'variant.size'];

    private const UNCATEGORIZED = 'none';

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

    /** GET /stock-checks/{id}?category_id= */
    public function show(Request $request, StockCheck $stockCheck): StockCheckResource
    {
        $data = $request->validate(['category_id' => $this->categoryRules()]);

        return $this->present($stockCheck, $this->categoryFrom($data));
    }

    public function store(StockCheckRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $check = StockCheck::create([
            'client_id' => $user->client_id,
            'location_id' => $data['location_id'],
            'check_no' => CodeGenerator::generate($user->client_id, 'stock_check', 'CHK'),
            'status' => 'draft',
            'note' => $data['note'] ?? null,
            'created_by' => $user->id,
        ]);

        StockCheckTelegramMessage::send($check, 'created');

        return $this->present($check)->response()->setStatusCode(201);
    }

    /** PUT /stock-checks/{id}: note only */
    public function update(StockCheckRequest $request, StockCheck $stockCheck): StockCheckResource
    {
        if (! in_array($stockCheck->status, ['draft', 'counting'], true)) {
            throw new StockException('A completed or cancelled stock check cannot be edited.');
        }

        $stockCheck->update($request->safe()->only('note'));

        return $this->present($stockCheck);
    }

    public function destroy(StockCheck $stockCheck): JsonResponse
    {
        if (! in_array($stockCheck->status, ['draft', 'cancelled'], true)) {
            throw new StockException('Only draft or cancelled stock checks can be deleted.');
        }

        $stockCheck->delete(); // items cascade
        StockCheckTelegramMessage::send($stockCheck, 'deleted');

        return response()->json(['message' => 'Stock check deleted successfully.']);
    }

    /** POST /stock-checks/{id}/start */
    public function start(StockCheck $stockCheck): StockCheckResource
    {
        $start = $this->service->startCheck($stockCheck);
        StockCheckTelegramMessage::send($start, 'started');

        return $this->present($start);
    }

    /** PUT /stock-checks/{id}/counts */
    public function saveCounts(Request $request, StockCheck $stockCheck): StockCheckResource
    {
        $needsItems = ! $request->boolean('complete') && ! $request->boolean('match_uncounted');

        $data = $request->validate([
            'items' => [Rule::requiredIf($needsItems), 'array'],
            'items.*.variant_id' => ['required', 'uuid', Rules::variant($request->user()->client_id), 'distinct'],
            'items.*.counted_qty' => ['present', 'nullable', 'integer', 'min:0', 'max:9999999'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
            'match_uncounted' => ['sometimes', 'boolean'],
            'complete' => ['sometimes', 'boolean'],
            'category_id' => $this->categoryRules(),
        ]);

        if ($request->boolean('complete')) {
            abort_unless($request->user()->can('stock-checks.approve'), 403, 'User does not have the right permissions.');
        }

        $categoryId = $this->categoryFrom($data);

        DB::transaction(function () use ($request, $stockCheck, $data, $categoryId) {
            $this->saveDraft($stockCheck, $data['items'] ?? [], $request->boolean('match_uncounted'), $categoryId);

            if ($request->boolean('complete')) {
                $this->finish($stockCheck, $request->user()->id);
            }
        });

        return $this->present($stockCheck->fresh(), $categoryId);
    }

    /** POST /stock-checks/{id}/complete */
    public function complete(Request $request, StockCheck $stockCheck): StockCheckResource
    {
        $summary = $stockCheck->stats;

        DB::transaction(function () use ($stockCheck, $request) {
            $this->finish($stockCheck, $request->user()->id);
        });

        // Send Telegram notification after successful transaction.
        StockCheckTelegramMessage::send($stockCheck->fresh(), 'completed', $summary);

        return $this->present($stockCheck->fresh());
    }

    /** POST /stock-checks/{id}/cancel */
    public function cancel(StockCheck $stockCheck): StockCheckResource
    {
        if (! in_array($stockCheck->status, ['draft', 'counting'], true)) {
            throw new StockException('Only draft or counting stock checks can be cancelled.');
        }

        $stockCheck->forceFill(['status' => 'cancelled', 'matched_counts' => null])->save();
        StockCheckTelegramMessage::send($stockCheck, 'cancelled');

        return $this->present($stockCheck);
    }

    private function finish(StockCheck $check, $userId): void
    {
        $this->service->completeCheck($check, $userId);

        $check->refresh()->forceFill(['matched_counts' => null])->save();
    }

    private function saveDraft(StockCheck $stockCheck, array $items, bool $matchUncounted, ?string $categoryId = null): void
    {
        // lock so two devices cannot overwrite each other's matched_counts
        $check = StockCheck::whereKey($stockCheck->getKey())->lockForUpdate()->firstOrFail();

        if ($check->status !== 'counting') {
            throw new StockException("Cannot save counts: {$check->check_no} (id {$check->id}) has status \"{$check->status}\", not \"counting\".");
        }

        $rows = $check->items()->get()->keyBy('variant_id');
        $stock = Stock::where('location_id', $check->location_id)->pluck('quantity', 'variant_id');
        $matched = $this->matchedCounts($check);
        $cleared = [];

        foreach ($items as $item) {
            $id = $item['variant_id'];
            $row = $rows->get($id);
            $old = $matched[$id] ?? null;
            unset($matched[$id]);

            if ($item['counted_qty'] === null) {
                $row?->delete();
                $rows->forget($id);
                $cleared[] = $id;
                continue;
            }

            $qty = (int) $item['counted_qty'];
            $system = (int) ($row?->system_qty ?? $old['qty'] ?? $stock->get($id, 0));
            $note = array_key_exists('note', $item) ? $item['note'] : ($row?->note ?? $old['note'] ?? null);

            if ($qty === $system) {
                $matched[$id] = ['qty' => $qty, 'note' => $note];
                $row?->delete();
                $rows->forget($id);
                continue;
            }

            $rows->put($id, $check->items()->updateOrCreate(
                ['variant_id' => $id],
                [
                    'system_qty' => $system,
                    'counted_qty' => $qty,
                    'difference_qty' => $qty - $system,
                    'note' => $note,
                ],
            ));
        }

        if ($matchUncounted) {
            // with a category selected, only that category is marked as matching
            $targets = $categoryId === null ? $stock : $this->stockInCategory($check, $categoryId);

            foreach ($targets as $id => $quantity) {
                if (! $rows->has($id) && ! isset($matched[$id]) && ! in_array($id, $cleared)) {
                    $matched[$id] = ['qty' => (int) $quantity, 'note' => null];
                }
            }
        }

        $check->forceFill(['matched_counts' => $matched !== [] ? json_encode($matched) : null])->touch();
    }

    /** [variant_id => quantity] of one category at the check's location */
    private function stockInCategory(StockCheck $check, string $categoryId): Collection
    {
        return Stock::with('variant.product')
            ->where('location_id', $check->location_id)
            ->get()
            ->filter(fn($stock) => $this->categoryOf($stock->variant) === $categoryId)
            ->pluck('quantity', 'variant_id');
    }

    private function matchedCounts(StockCheck $check): array
    {
        $raw = $check->getAttribute('matched_counts');

        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }

        return is_array($raw) ? $raw : [];
    }

    /**
     * counting: every variant of the location with saved counts merged in.
     * otherwise: only the stored difference rows.
     * $categoryId limits the returned lines; the category list always covers the whole check.
     */
    private function present(StockCheck $check, ?string $categoryId = null): StockCheckResource
    {
        $check->load('location');

        $stored = $check->items()->with(self::VARIANT_WITH)->get()->keyBy('variant_id');

        $lines = $check->status === 'counting'
            ? $this->liveLines($check, $stored)
            : $stored->map(fn($row) => $this->storedLine($row));

        $categories = $this->categoryList($lines);

        if ($categoryId !== null) {
            $lines = $lines->filter(fn($l) => $this->categoryOf($l['variant']) === $categoryId);
        }

        $check->loadCount('items');
        $check->setAttribute('lines', $this->sortLines($lines));

        return (new StockCheckResource($check))->additional(['categories' => $categories]);
    }

    private function categoryList(Collection $lines): Collection
    {
        $categories = $lines
            ->map(fn($l) => $l['variant']?->product?->category)
            ->filter()
            ->unique('id')
            ->sortBy('name_en', SORT_NATURAL | SORT_FLAG_CASE)
            ->map(fn($c) => ['id' => (string) $c->id, 'name_en' => $c->name_en, 'name_kh' => $c->name_kh])
            ->values();

        if ($lines->contains(fn($l) => $this->categoryOf($l['variant']) === self::UNCATEGORIZED)) {
            $categories->push(['id' => self::UNCATEGORIZED, 'name_en' => 'Uncategorized', 'name_kh' => null]);
        }

        return $categories;
    }

    private function categoryOf($variant): string
    {
        return (string) ($variant?->product?->category_id ?? self::UNCATEGORIZED);
    }

    /** accepts a string or a number (integer or uuid ids) */
    private function categoryRules(): array
    {
        return ['nullable', function (string $attribute, mixed $value, Closure $fail) {
            if (! is_string($value) && ! is_int($value)) {
                $fail("The {$attribute} field must be a string or an integer.");
            }
        }];
    }

    private function categoryFrom(array $data): ?string
    {
        return isset($data['category_id']) ? (string) $data['category_id'] : null;
    }

    private function liveLines(StockCheck $check, Collection $stored): Collection
    {
        $stocks = Stock::with(self::VARIANT_WITH)
            ->where('location_id', $check->location_id)
            ->get()
            ->keyBy('variant_id');

        $matched = $this->matchedCounts($check);

        $lines = $stocks->map(function ($stock) use ($stored, $matched) {
            $row = $stored->get($stock->variant_id);
            $match = $row ? null : ($matched[$stock->variant_id] ?? null);

            return [
                'variant' => $stock->variant,
                'system_qty' => (int) ($row?->system_qty ?? $match['qty'] ?? $stock->quantity),
                'counted_qty' => $row?->counted_qty ?? $match['qty'] ?? null,
                'difference_qty' => (int) ($row?->difference_qty ?? 0),
                'note' => $row?->note ?? $match['note'] ?? null,
                'min_quantity' => $stock->min_quantity,
                'avg_cost' => $stock->avg_cost,
            ];
        });

        // counted variants that have no stock row (system 0)
        $extra = $stored->reject(fn($row) => $stocks->has($row->variant_id))
            ->map(fn($row) => $this->storedLine($row));

        return $lines->values()->concat($extra->values());
    }

    /** same order as the web: product name -> product id -> sku */
    private function sortLines(Collection $lines): Collection
    {
        $key = fn($l) => [
            mb_strtolower((string) $l['variant']->product?->name_en),
            (string) $l['variant']->product?->getKey(),
            (string) $l['variant']->sku,
        ];

        return $lines->sort(fn($a, $b) => $key($a) <=> $key($b))->values();
    }

    private function storedLine($row): array
    {
        return [
            'variant' => $row->variant,
            'system_qty' => (int) $row->system_qty,
            'counted_qty' => $row->counted_qty,
            'difference_qty' => (int) $row->difference_qty,
            'note' => $row->note,
            'min_quantity' => null,
            'avg_cost' => null,
        ];
    }
}
