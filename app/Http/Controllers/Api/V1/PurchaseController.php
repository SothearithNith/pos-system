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
use App\Services\PurchaseTelegramMessage;
use App\Support\Rules;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PurchaseController extends Controller
{
    private const WITH = [
        'supplier',
        'location',
        'items.variant.product',
        'items.variant.color',
        'items.variant.size',
        'payments.paymentMethod',
    ];

    public function __construct(
        private PurchaseService $service,
        private ImageUploadService $uploads,
    ) {}

    private function clientIdOrNull(Request $request): ?int
    {
        $id = $request->user()?->client_id;

        return $id ? (int) $id : null;
    }

    private function clientId(Request $request): int
    {
        return $this->clientIdOrNull($request) ?? abort(403, 'Only a client user can change purchases.');
    }

    private function scoped(Request $request): Builder
    {
        $clientId = $this->clientIdOrNull($request);

        return $clientId
            ? Purchase::query()->where('client_id', $clientId)
            : Purchase::withoutGlobalScopes();
    }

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

    private function resolveImage(?string $filePath, ?string $externalLink = null): ?string
    {
        if ($filePath) {
            return Str::startsWith($filePath, ['http://', 'https://'])
                ? $filePath
                : $this->uploads->url($filePath);
        }

        return $externalLink ?: null;
    }

    private function sanitizeNote(?string $note): ?string
    {
        if ($note === null) {
            return null;
        }

        $clean = trim(strip_tags($note, '<b><strong><i><em><u><ul><ol><li><br><p>'));

        return trim(strip_tags($clean)) === '' ? null : $clean;
    }

    /* ---------------------------------------------------------------- */
    /*  List                                                             */
    /* ---------------------------------------------------------------- */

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
            ->with(['supplier', 'location', 'items.variant.product', 'items.variant.color', 'items.variant.size'])
            ->withCount('items')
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

        $clients = $this->clientIdOrNull($request)
            ? (object) []
            : Client::whereIn('id', $purchases->pluck('client_id')->unique())->pluck('name_en', 'id');

        return PurchaseResource::collection($purchases)->additional(['clients' => $clients]);
    }

    public function summary(Request $request): JsonResponse
    {
        $counts = $this->dated($request)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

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
    /*  Lookups                                                          */
    /* ---------------------------------------------------------------- */

    public function products(Request $request, PurchaseLookup $lookup): JsonResponse
    {
        $clientId = $this->clientId($request);
        $data = $this->lookupParams($request, $clientId);

        $products = $lookup->products($clientId, $data['location_id'] ?? null, (string) ($data['search'] ?? ''))
            ->map(fn($p) => [
                'id' => $p->id,
                'name_en' => $p->name_en,
                'name_kh' => $p->name_kh,
                'image_url' => $this->resolveImage($p->image_url, $p->image_link),
            ])->values();

        return response()->json(['data' => $products]);
    }

    public function productVariants(Request $request, string $product, PurchaseLookup $lookup)
    {
        $clientId = $this->clientId($request);
        $data = $this->lookupParams($request, $clientId);

        $variants = $lookup->variantsOf(
            $clientId,
            $product,
            $data['location_id'] ?? null,
            (string) ($data['search'] ?? '')
        )->loadMissing(['color', 'size']);

        return VariantResource::collection($variants);
    }

    public function paymentMethods(Request $request): JsonResponse
    {
        $clientId = $this->clientId($request);
        $model = (new Purchase)->payments()->getRelated()->paymentMethod()->getRelated();

        $methods = $model->newQuery()
            ->when(
                Schema::hasColumn($model->getTable(), 'client_id'),
                fn($q) => $q->where(fn($w) => $w->where('client_id', $clientId)->orWhereNull('client_id'))
            )
            ->orderBy('name_en')
            ->get()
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
        $uploadedPath = null;

        try {
            if ($request->hasFile('invoice_file')) {
                $uploadedPath = $this->uploads->upload($request->file('invoice_file'), 'purchases/invoices');
            }

            $purchase = DB::transaction(function () use ($data, $user, $clientId, $uploadedPath) {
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
                    'invoice_file' => $uploadedPath,
                    'currency' => strtoupper($data['currency'] ?? 'USD'),
                    'exchange_rate' => $rate,
                    ...$totals,
                    'status' => 'draft',
                    'note' => $this->sanitizeNote($data['note'] ?? null),
                    'created_by' => $user->id,
                ]);

                $p->items()->createMany($lines);

                return $p;
            });
        } catch (\Throwable $e) {
            if ($uploadedPath) {
                $this->uploads->delete($uploadedPath);
            }

            throw $e;
        }

        return $this->present($purchase)->response()->setStatusCode(201);
    }

    /** draft only (for file uploads on update, send POST with _method=PUT or multipart/form-data) */
    public function update(PurchaseRequest $request, string $purchase): PurchaseResource
    {
        $purchase = $this->findOwn($request, $purchase);

        if ($purchase->status !== 'draft') {
            throw new StockException('Only draft purchases can be edited.');
        }

        $data = $request->validated();
        $uploadedPath = null;
        $oldPathToDelete = null;

        try {
            if ($request->hasFile('invoice_file')) {
                $uploadedPath = $this->uploads->upload($request->file('invoice_file'), 'purchases/invoices');
            }

            DB::transaction(function () use ($data, $request, $purchase, $uploadedPath, &$oldPathToDelete) {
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

                $fields = collect($data)->only(['supplier_id', 'location_id', 'supplier_invoice_no', 'currency'])->all();
                if (isset($fields['currency'])) {
                    $fields['currency'] = strtoupper($fields['currency']);
                }
                if (array_key_exists('note', $data)) {
                    $fields['note'] = $this->sanitizeNote($data['note']);
                }

                if ($uploadedPath) {
                    if ($purchase->invoice_file) {
                        $oldPathToDelete = $purchase->invoice_file;
                    }
                    $fields['invoice_file'] = $uploadedPath;
                } elseif ($request->boolean('remove_invoice_file')) {
                    if ($purchase->invoice_file) {
                        $oldPathToDelete = $purchase->invoice_file;
                    }
                    $fields['invoice_file'] = null;
                }

                $purchase->update([...$fields, 'exchange_rate' => $rate, ...$totals]);

                if (isset($data['items'])) {
                    $purchase->items()->delete();
                    $purchase->items()->createMany($lines);
                }
            });

            if ($oldPathToDelete) {
                $this->uploads->delete($oldPathToDelete);
            }
        } catch (\Throwable $e) {
            if ($uploadedPath) {
                $this->uploads->delete($uploadedPath);
            }

            throw $e;
        }

        return $this->present($purchase->fresh());
    }

    public function destroy(Request $request, string $purchase): JsonResponse
    {
        $purchase = $this->findOwn($request, $purchase);

        if (! in_array($purchase->status, ['draft', 'cancelled'])) {
            throw new StockException('Only draft or cancelled purchases can be deleted.');
        }

        $invoiceFile = $purchase->invoice_file;

        // Load relationships before deleting
        $purchase->load(['supplier', 'location']);

        $purchase->delete();

        if ($invoiceFile) {
            $this->uploads->delete($invoiceFile);
        }

        // Send Telegram notification
        PurchaseTelegramMessage::send($purchase, 'deleted');

        return response()->json([
            'message' => 'Purchase deleted successfully.',
        ]);
    }

    /* ---------------------------------------------------------------- */
    /*  Actions                                                          */
    /* ---------------------------------------------------------------- */

    public function order(Request $request, string $purchase): PurchaseResource
    {
        $ordered = $this->service->order(
            $this->findOwn($request, $purchase)
        );

        PurchaseTelegramMessage::send($ordered, 'ordered');

        return $this->present($ordered);
    }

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
            ->values()
            ->all();

        $received = $this->service->receive(
            $purchase,
            $lines,
            $request->user()->id
        );

        PurchaseTelegramMessage::send($received, 'received', [
            'received' => $lines,
        ]);

        return $this->present($received);
    }

    public function pay(Request $request, string $purchase): PurchaseResource
    {
        $clientId = $this->clientId($request);
        $purchase = $this->find($request, $purchase);

        $request->merge([
            'currency' => strtoupper(
                (string) ($request->input('currency') ?: $purchase->currency)
            ),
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

        $paid = $this->service->pay(
            $purchase,
            $data,
            $request->user()->id
        );

        PurchaseTelegramMessage::send($paid, 'paid', [
            'payment' => $data,
        ]);

        return $this->present($paid);
    }

    public function cancel(Request $request, string $purchase): PurchaseResource
    {
        $cancelled = $this->service->cancel(
            $this->findOwn($request, $purchase)
        );

        PurchaseTelegramMessage::send($cancelled, 'cancelled');

        return $this->present($cancelled);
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
