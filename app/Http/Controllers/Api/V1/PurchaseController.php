<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\StockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PurchaseRequest;
use App\Http\Resources\Api\V1\PurchaseResource;
use App\Http\Resources\Api\V1\VariantResource;
use App\Models\Client;
use App\Models\Purchase;
use App\Services\CodeGenerator;
use App\Services\ImageUploadService;
use App\Services\PurchaseLookup;
use App\Services\PurchaseService;
use App\Support\Rules;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
class PurchaseController extends Controller
{
    private const WITH = ['supplier', 'location', 'items.variant.product', 'payments.paymentMethod'];

    public function __construct(private PurchaseService $service) {} 
    private function clientIdOrNull(Request $request): ?int
    {
        $id = $request->user()?->client_id;

        return $id ? (int) $id : null;
    }

    /** For every action that changes data: 403 for a platform user. */
    private function clientId(Request $request): int
    {
        return $this->clientIdOrNull($request) ?? abort(403, 'Only a client user can change purchases.');
    }

    private function scoped(Request $request): Builder
    {
        $clientId = $this->clientIdOrNull($request);

        // platform user sees every client's purchases, so client-scoping global scopes are skipped
        return $clientId
            ? Purchase::query()->where('client_id', $clientId)
            : Purchase::withoutGlobalScopes();
    }

    /** Scoped purchases inside the chosen date range (list and summary) */
    private function dated(Request $request): Builder
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        return $this->scoped($request)
            ->when($request->filled('from'), fn($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn($q) => $q->whereDate('created_at', '<=', $request->to));
    }

    private function find(Request $request, string $id): Purchase
    {
        return $this->scoped($request)->findOrFail($id);
    }

    private function findOwn(Request $request, string $id): Purchase
    {
        $this->clientId($request);

        return $this->find($request, $id);
    }

    private function like(): string
    {
        return DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
    }

    /* ---------------------------------------------------------------- */
    /*  List                                                             */
    /* ---------------------------------------------------------------- */

    /** GET /purchases?search=&status=&payment_status=&supplier_id=&location_id=&from=&to=&per_page= */
    public function index(Request $request)
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['draft', 'ordered', 'partial', 'received', 'cancelled'])],
            'payment_status' => ['nullable', Rule::in(['unpaid', 'partial', 'paid'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $like = $this->like();
        $search = trim((string) $request->query('search', ''));

        $purchases = $this->dated($request)
            ->with(['supplier', 'location', 'items.variant.product'])->withCount('items')
            ->withSum('items as ordered_qty', 'quantity')
            ->withSum('items as received_total', 'received_qty')
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
            ->when($request->filled('payment_status'), fn($q) => $q->where('payment_status', $request->payment_status))
            ->when($request->filled('supplier_id'), fn($q) => $q->where('supplier_id', $request->supplier_id))
            ->when($request->filled('location_id'), fn($q) => $q->where('location_id', $request->location_id))
            ->when($search !== '', fn($q) => $q->where(fn($w) => $w
                ->where('purchase_no', $like, "%{$search}%")
                ->orWhere('supplier_invoice_no', $like, "%{$search}%")
                ->orWhereHas('supplier', fn($s) => $s->where('name_en', $like, "%{$search}%"))))
            ->latest()
            ->paginate($request->integer('per_page', 10));

        // platform user: client names for the rows (like the web list)
        $clients = $this->clientIdOrNull($request)
            ? (object) []
            : Client::whereIn('id', $purchases->pluck('client_id')->unique())->pluck('name_en', 'id');

        return PurchaseResource::collection($purchases)->additional(['clients' => $clients]);
    }

    /**
     * GET /purchases/summary?from=&to= : the numbers of the web tiles and tabs.
     */
    public function summary(Request $request): JsonResponse
    {
        $counts = $this->dated($request)->selectRaw('status, count(*) as total')
            ->groupBy('status')->pluck('total', 'status');

        // unpaid amount converted to the base currency, so mixed currencies add up
        $due = (float) $this->dated($request)
            ->whereIn('status', ['ordered', 'partial', 'received'])
            ->sum(DB::raw('(total - paid_amount) * exchange_rate'));

        return response()->json(['data' => [
            'all' => (int) $counts->sum(),
            'waiting_to_receive' => (int) (($counts['ordered'] ?? 0) + ($counts['partial'] ?? 0)),
            'received' => (int) ($counts['received'] ?? 0),
            'counts' => $counts,
            'amount_due_base' => round($due, 2),
        ]]);
    }

    /* ---------------------------------------------------------------- */
    /*  Lookups (same as the web form)                                   */
    /* ---------------------------------------------------------------- */

    /** Step 1: GET /purchases/lookup/products?search=&location_id= */
    public function products(Request $request, PurchaseLookup $lookup): JsonResponse
    {
        $clientId = $this->clientId($request);
        $data = $this->lookupParams($request, $clientId);
        $images = app(ImageUploadService::class);

        $products = $lookup->products($clientId, $data['location_id'] ?? null, (string) ($data['search'] ?? ''))
            ->map(fn($p) => [
                'id' => $p->id,
                'name_en' => $p->name_en,
                'name_kh' => $p->name_kh,
                'image_url' => $p->image_url ? $images->url($p->image_url) : null,
            ])->values();

        return response()->json(['data' => $products]);
    }

    /** Step 2: GET /purchases/lookup/products/{product}/variants?location_id= */
    public function productVariants(Request $request, string $product, PurchaseLookup $lookup)
    {
        $clientId = $this->clientId($request);
        $data = $this->lookupParams($request, $clientId);

        $variants = $lookup->variantsOf($clientId, $product, $data['location_id'] ?? null)
            ->loadMissing(['color', 'size']);

        return VariantResource::collection($variants);
    }

    /** For the pay screen: GET /purchases/lookup/payment-methods */
    public function paymentMethods(Request $request): JsonResponse
    {
        $clientId = $this->clientId($request);
        $model = (new Purchase)->payments()->getRelated()->paymentMethod()->getRelated();

        $methods = $model->newQuery()
            ->when(
                Schema::hasColumn($model->getTable(), 'client_id'),
                fn($q) => $q->where(fn($w) => $w->where('client_id', $clientId)->orWhereNull('client_id'))
            )
            ->orderBy('name_en')->get()
            ->map(fn($m) => ['id' => $m->id, 'code' => $m->code, 'name_en' => $m->name_en])
            ->values();

        return response()->json(['data' => $methods]);
    }

    /* ---------------------------------------------------------------- */
    /*  CRUD                                                             */
    /* ---------------------------------------------------------------- */

    public function show(Request $request, string $purchase): PurchaseResource
    {
        return $this->present($this->find($request, $purchase));
    }

    public function store(PurchaseRequest $request): JsonResponse
    {
        $clientId = $this->clientId($request);
        $data = $request->validated();
        $user = $request->user();

        $purchase = DB::transaction(function () use ($data, $user, $clientId) {
            $rate = (float) ($data['exchange_rate'] ?? 1);

            [$lines, $totals] = $this->service->calculate(
                $data['items'],
                (float) ($data['discount_amount'] ?? 0),
                (float) ($data['tax_amount'] ?? 0),
                $rate,
            );

            $p = Purchase::create([
                'client_id' => $clientId,
                'location_id' => $data['location_id'],
                'supplier_id' => $data['supplier_id'],
                'purchase_no' => CodeGenerator::generate($clientId, 'purchase', 'PO'),
                'supplier_invoice_no' => $data['supplier_invoice_no'] ?? null,
                'currency' => strtoupper($data['currency'] ?? 'USD'),
                'exchange_rate' => $rate,
                ...$totals,
                'status' => 'draft',
                'note' => $data['note'] ?? null,
                'created_by' => $user->id,
            ]);

            $p->items()->createMany($lines);

            return $p;
        });

        return $this->present($purchase)->response()->setStatusCode(201);
    }

    /** draft only */
    public function update(PurchaseRequest $request, string $purchase): PurchaseResource
    {
        $purchase = $this->findOwn($request, $purchase);

        if ($purchase->status !== 'draft') {
            throw new StockException('Only draft purchases can be edited.');
        }

        $data = $request->validated();

        DB::transaction(function () use ($data, $purchase) {
            $rate = (float) ($data['exchange_rate'] ?? $purchase->exchange_rate);
            $items = $data['items'] ?? $purchase->items->map(fn($i) => [
                'variant_id' => $i->variant_id,
                'quantity' => $i->quantity,
                'unit_cost' => $i->unit_cost,
                'discount_amount' => $i->discount_amount,
            ])->all();

            [$lines, $totals] = $this->service->calculate(
                $items,
                (float) ($data['discount_amount'] ?? $purchase->discount_amount),
                (float) ($data['tax_amount'] ?? $purchase->tax_amount),
                $rate,
            );

            $fields = collect($data)->only(['supplier_id', 'location_id', 'supplier_invoice_no', 'currency', 'note'])->all();
            if (isset($fields['currency'])) {
                $fields['currency'] = strtoupper($fields['currency']);
            }

            $purchase->update([...$fields, 'exchange_rate' => $rate, ...$totals]);

            if (isset($data['items'])) {
                $purchase->items()->delete();
                $purchase->items()->createMany($lines);
            }
        });

        return $this->present($purchase->fresh());
    }

    public function destroy(Request $request, string $purchase): JsonResponse
    {
        $purchase = $this->findOwn($request, $purchase);

        if (! in_array($purchase->status, ['draft', 'cancelled'])) {
            throw new StockException('Only draft or cancelled purchases can be deleted.');
        }

        $purchase->delete(); // items + payments cascade

        return response()->json(['message' => 'Purchase deleted successfully.']);
    }

    /* ---------------------------------------------------------------- */
    /*  Actions                                                          */
    /* ---------------------------------------------------------------- */

    public function order(Request $request, string $purchase): PurchaseResource
    {
        return $this->present($this->service->order($this->findOwn($request, $purchase)));
    }

    /**
     * Body optional: { "items": [ { "item_id": 1, "quantity": 20 } ] }
     * No body = receive everything still due (what the web modal fills in).
     * Lines with quantity 0 are skipped; none left -> "Nothing to receive."
     */
    public function receive(Request $request, string $purchase): PurchaseResource
    {
        $purchase = $this->findOwn($request, $purchase)->load('items');

        $data = $request->validate([
            'items' => ['sometimes', 'array'],
            'items.*.item_id' => ['required', 'integer', 'distinct', Rule::in($purchase->items->modelKeys())],
            'items.*.quantity' => ['required', 'integer', 'min:0'],
        ]);

        $lines = collect($data['items'] ?? $purchase->items->map(fn($i) => [
            'item_id' => $i->id,
            'quantity' => $i->quantity - $i->received_qty,
        ]))
            ->map(fn($l) => ['item_id' => (int) $l['item_id'], 'quantity' => (int) $l['quantity']])
            ->filter(fn($l) => $l['quantity'] > 0)
            ->values()->all();

        return $this->present($this->service->receive($purchase, $lines, $request->user()->id));
    }

    /** currency defaults to the purchase currency, paid_at to today (like the web modal) */
    public function pay(Request $request, string $purchase): PurchaseResource
    {
        $clientId = $this->clientId($request);
        $purchase = $this->find($request, $purchase);

        $request->merge([
            'currency' => strtoupper((string) ($request->input('currency') ?: $purchase->currency)),
            'paid_at' => $request->input('paid_at') ?: now()->toDateString(),
        ]);

        $data = $request->validate([
            'payment_method_id' => ['required', Rules::paymentMethod($clientId)],
            'amount' => ['required', 'numeric', 'gt:0'],
            'currency' => ['required', 'string', 'size:3'],
            'exchange_rate' => ['nullable', 'numeric', 'gt:0'],
            'reference_no' => ['nullable', 'string', 'max:255'],
            'paid_at' => ['nullable', 'date'],
        ]);

        return $this->present($this->service->pay($purchase, $data, $request->user()->id));
    }

    public function cancel(Request $request, string $purchase): PurchaseResource
    {
        return $this->present($this->service->cancel($this->findOwn($request, $purchase)));
    }

    /* ---------------------------------------------------------------- */

    private function lookupParams(Request $request, int $clientId): array
    {
        return $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'location_id' => ['nullable', Rule::exists('stock_locations', 'id')->where('client_id', $clientId)],
        ]);
    }

    private function present(Purchase $purchase): PurchaseResource
    {
        $purchase->load(self::WITH)->setRelation('movements', $purchase->stockMovements());

        return new PurchaseResource($purchase);
    }
}
