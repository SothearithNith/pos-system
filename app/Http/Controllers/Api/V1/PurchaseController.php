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
use App\Livewire\Concerns\UsesExchangeRate;
use App\Models\SerialNumber;
use App\Models\Supplier;
use App\Models\Tax;
use App\Support\NoteHtml;
use Illuminate\Validation\ValidationException;

class PurchaseController extends Controller
{
    use UsesExchangeRate;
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
    ) {
    }

    private function clientIdOrNull(Request $request): ?int
    {
        $id = $request->user()?->client_id;

        return $id ? (int) $id : null;
    }

    private function clientId(Request $request): int
    {
        return $this->clientIdOrNull($request) ?? abort(403, 'Only a client user can change purchases.');
    }



    private function dated(Request $request): Builder
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        return $this->scoped($request)
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->to));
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
    private function locationIds(Request $request): array
    {
        return $request->user()->locations->pluck('id')->all();
    }

    private function scoped(Request $request): Builder
    {
        $clientId = $this->clientIdOrNull($request);

        return $clientId
            ? Purchase::query()->where('client_id', $clientId)->whereIn('location_id', $this->locationIds($request))
            : Purchase::withoutGlobalScopes();
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => __($message)]);
    }

    private function checkLocation(Request $request, $id): void
    {
        if (! in_array((int) $id, $this->locationIds($request))) {
            $this->fail('location_id', 'You do not have access to this location.');
        }
    }

    public function formData(Request $request): JsonResponse
    {
        $clientId = $this->clientId($request);

        return response()->json(['data' => [
            'base_currency' => $this->baseCurrency(),
            'usd_to_khr' => $this->latestRate()?->usd_to_khr,
            'suppliers' => Supplier::query()->availableTo($clientId)->where('is_active', true)
                ->orderBy('name_en')->get(['id', 'code', 'name_en']),
            'locations' => (new Purchase())->location()->getRelated()->newQuery()
                ->where('client_id', $clientId)->whereIn('id', $this->locationIds($request))
                ->orderBy('name_en')->get(['id', 'code', 'name_en']),
            'taxes' => Tax::query()->where('is_active', true)
                ->where(fn ($q) => $q->where('client_id', $clientId)->orWhereNull('client_id'))
                ->orderBy('name_en')->get(['id', 'name_en', 'rate', 'is_default']),
        ]]);
    }

    /** @return array{0: array, 1: array, 2: array} lines, header, extra columns */
    private function amounts(array $data, ?Purchase $p, array $items, int $clientId): array
    {
        $currency = strtoupper($data['currency'] ?? $p?->currency ?? $this->baseCurrency());

        if (! in_array($currency, ['USD', 'KHR'])) {
            $this->fail('currency', 'Currency must be USD or KHR.');
        }

        $khr = (float) ($data['khr_rate'] ?? $p?->usd_to_khr ?? $this->latestRate()?->usd_to_khr ?? 0);
        $rate = $this->toBase($currency, $khr);

        if ($khr <= 0 || $rate <= 0) {
            $this->fail('khr_rate', 'Enter the exchange rate first.');
        }

        $decimals = $currency === 'KHR' ? 0 : 2;
        $storedType = $p?->discount_type ?: 'fixed';
        $type = $data['discount_type'] ?? $storedType;

        $stored = $p && $type === $storedType
            ? ($p->discount_value ?: ($type === 'fixed' ? $p->discount_amount : 0))
            : 0;
        $value = (float) (array_key_exists('discount_value', $data) ? $data['discount_value'] : $stored);

        if ($type === 'percent' && $value > 100) {
            $this->fail('discount_value', 'Discount cannot be more than 100%.');
        }

        $taxId = array_key_exists('tax_id', $data) ? $data['tax_id'] : $p?->tax_id;
        $tax = $taxId ? Tax::query()
            ->where(fn ($q) => $q->where('client_id', $clientId)->orWhereNull('client_id'))
            ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $p?->tax_id))
            ->find($taxId) : null;

        if ($taxId && ! $tax) {
            $this->fail('tax_id', 'Invalid tax.');
        }

        [, $before] = $this->service->calculate($items, 0, 0, $rate);

        $discount = $type === 'percent' ? round($before['subtotal'] * $value / 100, $decimals) : $value;
        $taxAmount = round(max(0, $before['subtotal'] - $discount) * (float) ($tax?->rate ?? 0) / 100, $decimals);

        [$lines, $totals] = $this->service->calculate($items, $discount, $taxAmount, $rate);

        return [
            $lines,
            [...$totals, 'currency' => $currency, 'exchange_rate' => $rate],
            [
                'usd_to_khr' => $khr,
                'exchange_rate_id' => $this->rateId($khr),
                'discount_type' => $type,
                'discount_value' => $value,
                'tax_id' => $tax?->id,
                'tax_rate' => $tax?->rate,
            ],
        ];
    }

    public function store(PurchaseRequest $request): JsonResponse
    {
        $clientId = $this->clientId($request);
        $data = $request->validated();
        $this->checkLocation($request, $data['location_id']);

        [$lines, $header, $extra] = $this->amounts($data, null, $data['items'], $clientId);
        $path = null;

        if ($request->hasFile('invoice_file')) {
            $path = $this->uploads->upload($request->file('invoice_file'), 'purchases/invoices')
                ?: $this->fail('invoice_file', 'The file could not be uploaded. Try again.');
        }

        try {
            $purchase = DB::transaction(function () use ($request, $data, $clientId, $lines, $header, $extra, $path) {
                $p = Purchase::create([
                    ...$header,
                    'client_id' => $clientId,
                    'location_id' => $data['location_id'],
                    'supplier_id' => $data['supplier_id'],
                    'supplier_invoice_no' => $data['supplier_invoice_no'] ?? null,
                    'invoice_file' => $path,
                    'purchase_no' => CodeGenerator::generate($clientId, 'purchase', 'PO'),
                    'status' => 'draft',
                    'note' => NoteHtml::clean($data['note'] ?? null) ?: null,
                    'created_by' => $request->user()->id,
                ]);

                $p->forceFill($extra)->save();
                $p->items()->createMany($lines);

                return $p;
            });
        } catch (\Throwable $e) {
            if ($path) {
                $this->uploads->delete($path);
            }

            throw $e;
        }

        return $this->present($purchase)->response()->setStatusCode(201);
    }

    public function update(PurchaseRequest $request, string $purchase): PurchaseResource
    {
        $clientId = $this->clientId($request);
        $p = $this->find($request, $purchase)->load('items');
        $data = $request->validated();

        if ($p->status !== 'draft') {
            throw new StockException('Only draft purchases can be edited.');
        }

        if (isset($data['location_id'])) {
            $this->checkLocation($request, $data['location_id']);
        }

        // stored costs are in the old currency, so new costs are needed
        if (isset($data['currency']) && strtoupper($data['currency']) !== $p->currency && ! isset($data['items'])) {
            $this->fail('items', 'Send the items again when changing currency.');
        }

        $items = $data['items'] ?? $p->items->map(fn ($i) => $i->only(['variant_id', 'quantity', 'unit_cost', 'discount_amount']))->all();
        [$lines, $header, $extra] = $this->amounts($data, $p, $items, $clientId);

        $fields = collect($data)->only(['supplier_id', 'location_id', 'supplier_invoice_no'])->all();

        if (array_key_exists('note', $data)) {
            $fields['note'] = NoteHtml::clean($data['note']) ?: null;
        }

        $path = null;
        $old = $p->invoice_file;

        if ($request->hasFile('invoice_file')) {
            $path = $this->uploads->upload($request->file('invoice_file'), 'purchases/invoices')
                ?: $this->fail('invoice_file', 'The file could not be uploaded. Try again.');
            $fields['invoice_file'] = $path;
        } elseif ($request->boolean('remove_invoice_file')) {
            $fields['invoice_file'] = null;
        }

        try {
            DB::transaction(function () use ($p, $data, $fields, $header, $extra, $lines) {
                if (Purchase::query()->lockForUpdate()->findOrFail($p->id)->status !== 'draft') {
                    throw new StockException('Only draft purchases can be edited.');
                }

                $p->forceFill([...$fields, ...$header, ...$extra])->save();

                if (isset($data['items'])) {
                    $p->items()->delete();
                    $p->items()->createMany($lines);
                }
            });
        } catch (\Throwable $e) {
            if ($path) {
                $this->uploads->delete($path);
            }

            throw $e;
        }

        if ($old && array_key_exists('invoice_file', $fields)) {
            $this->uploads->delete($old);
        }

        return $this->present($p->fresh());
    }

    public function receive(Request $request, string $purchase): PurchaseResource
    {
        $p = $this->findOwn($request, $purchase)->load('items.variant.product');
        $items = $p->items->keyBy('id');

        $data = $request->validate([
            'items' => ['sometimes', 'array'],
            'items.*.item_id' => ['required', 'integer', 'distinct', Rule::in($p->items->modelKeys())],
            'items.*.quantity' => ['nullable', 'integer', 'min:0'],
            'items.*.serials' => ['sometimes', 'array'],
            'items.*.serials.*' => ['required', 'string', 'max:255', 'distinct:ignore_case'],
        ]);

        // no items sent = receive everything still open
        $input = $data['items'] ?? $items->map(fn ($i) => [
            'item_id' => $i->id,
            'quantity' => $i->quantity - $i->received_qty,
        ])->values()->all();

        $lines = [];
        $serials = [];

        foreach ($input as $row) {
            $item = $items[(int) $row['item_id']];
            $qty = (int) ($row['quantity'] ?? 0);

            if ($item->variant?->product?->has_serial) {
                $list = array_values($row['serials'] ?? []);

                if (! $list && $qty > 0) {
                    $this->fail('items', "Serial numbers are required for item {$item->id}.");
                }

                $qty = count($list);
                $serials[$item->id] = $list;
            }

            if ($qty > 0) {
                $lines[] = ['item_id' => $item->id, 'quantity' => $qty];
            }
        }

        $all = collect($serials)->flatten();
        $taken = SerialNumber::where('client_id', $p->client_id)
            ->whereIn('serial_number', $all->all())->pluck('serial_number');

        if ($taken->isNotEmpty()) {
            $this->fail('items', 'Serial numbers already exist: ' . $taken->implode(', '));
        }

        $received = DB::transaction(function () use ($request, $p, $items, $lines, $serials) {
            $received = $this->service->receive($p, $lines, $request->user()->id);

            foreach ($serials as $id => $list) {
                foreach ($list as $serial) {
                    SerialNumber::create([
                        'client_id' => $p->client_id,
                        'variant_id' => $items[$id]->variant_id,
                        'location_id' => $p->location_id,
                        'serial_number' => $serial,
                        'status' => SerialNumber::IN_STOCK,
                        'cost_price' => round((float) $items[$id]->unit_cost * (float) $p->exchange_rate, 2),
                    ]);
                }
            }

            return $received;
        });

        PurchaseTelegramMessage::send($received, 'received', ['received' => $lines]);

        return $this->present($received);
    }

    public function pay(Request $request, string $purchase): PurchaseResource
    {
        $clientId = $this->clientId($request);
        $p = $this->find($request, $purchase);

        $request->merge(['currency' => strtoupper((string) ($request->input('currency') ?: $p->currency))]);

        $data = $request->validate([
            'payment_method_id' => ['required', Rules::paymentMethod($clientId)],
            'amount' => ['required', 'numeric', 'gt:0'],
            'currency' => ['required', 'in:USD,KHR,' . $p->currency],
            'khr_rate' => ['nullable', 'numeric', 'gt:0'],
            'reference_no' => ['nullable', 'string', 'max:255'],
            'paid_at' => ['nullable', 'date'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $khr = (float) ($data['khr_rate'] ?? $this->latestRate()?->usd_to_khr ?? 0);

        if ($khr <= 0) {
            $this->fail('khr_rate', 'Enter the exchange rate first.');
        }

        unset($data['attachment']);
        $data['khr_rate'] = $khr;
        $data['exchange_rate'] = $this->toBase($data['currency'], $khr);
        $data['exchange_rate_id'] = $this->rateId($khr);
        $path = null;

        if ($request->hasFile('attachment')) {
            $path = $this->uploads->upload($request->file('attachment'), 'purchases/payments')
                ?: $this->fail('attachment', 'The file could not be uploaded. Try again.');
        }

        try {
            $paid = DB::transaction(function () use ($request, $p, $data, $path) {
                Purchase::query()->lockForUpdate()->findOrFail($p->id);
                $before = $p->payments()->pluck('id');

                $paid = $this->service->pay($p, $data, $request->user()->id);

                if ($path) {
                    $p->payments()->whereNotIn('id', $before)->firstOrFail()
                        ->forceFill(['attachment' => $path])->save();
                }

                return $paid;
            });
        } catch (\Throwable $e) {
            if ($path) {
                $this->uploads->delete($path);
            }

            throw $e;
        }

        PurchaseTelegramMessage::send($paid, 'paid', ['payment' => $data]);

        return $this->present($paid);
    }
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
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->payment_status))
            ->when($request->filled('supplier_id'), fn ($q) => $q->where('supplier_id', $request->supplier_id))
            ->when($request->filled('location_id'), fn ($q) => $q->where('location_id', $request->location_id))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('purchase_no', $like, "%{$search}%")
                ->orWhere('supplier_invoice_no', $like, "%{$search}%")
                ->orWhereHas('supplier', fn ($s) => $s->where('name_en', $like, "%{$search}%"))))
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
            ->map(fn ($p) => [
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
        $model = (new Purchase())->payments()->getRelated()->paymentMethod()->getRelated();

        $methods = $model->newQuery()
            ->when(
                Schema::hasColumn($model->getTable(), 'client_id'),
                fn ($q) => $q->where(fn ($w) => $w->where('client_id', $clientId)->orWhereNull('client_id'))
            )
            ->orderBy('name_en')
            ->get()
            ->map(fn ($m) => ['id' => $m->id, 'code' => $m->code, 'name_en' => $m->name_en])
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
