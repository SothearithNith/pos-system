<?php

namespace App\Livewire\Purchase;

use App\Exceptions\StockException;
use App\Http\Requests\Api\V1\PurchaseRequest;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\CodeGenerator;
use App\Services\ImageUploadService;
use App\Services\PurchaseService;
use App\Support\Rules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Purchase')]
class PurchaseList extends Component
{
    use WithPagination;

    // ---- Filters ----
    public string $search = '';
    public string $status = '';
    public string $paymentStatus = '';
    public int $perPage = 10;
    public ?string $from = '';
    public ?string $to = '';

    // ---- Which modal is open: form | view | receive | pay ----
    #[Locked]
    public ?string $modal = null;
    #[Locked]
    public ?int $purchaseId = null;

    // ---- Purchase form (same keys as PurchaseRequest) ----
    public $supplier_id = '';
    public $location_id = '';
    public $supplier_invoice_no = '';
    public $currency = 'USD';
    public $exchange_rate = 1;
    public $discount_amount = '';
    public $tax_amount = '';
    public $note = '';
    public array $items = [];
    public string $variantSearch = '';

    // ---- Receive ----
    public array $receiveQty = [];

    // ---- Payment ----
    public array $payment = [];

    /* ---------------------------------------------------------------- */
    /*  Scope                                                            */
    /* ---------------------------------------------------------------- */

    /** null = platform user (view only, a purchase must belong to a client) */
    #[Computed]
    public function clientId(): ?int
    {
        $id = auth()->user()?->client_id;

        return $id ? (int) $id : null;
    }

    private function scoped()
    {
        // master admin (no client) sees every client's purchases, so client-scoping global scopes are skipped
        return $this->clientId
            ? Purchase::query()->where('client_id', $this->clientId)
            : Purchase::withoutGlobalScopes();
    }

    public function mount(): void
    {
        $this->today();
    }

    public function today(): void
    {
        $this->from = $this->to = now()->toDateString();
        $this->resetPage();
    }

    /** Scoped purchases inside the chosen date range (list, tabs and tiles) */
    private function dated()
    {
        return $this->scoped()
            ->when($this->from, fn($q) => $q->whereDate('created_at', '>=', $this->from))
            ->when($this->to, fn($q) => $q->whereDate('created_at', '<=', $this->to));
    }

    public function clearDates(): void
    {
        $this->reset(['from', 'to']);
        $this->resetPage();
    }

    private function find(?int $id): Purchase
    {
        return $this->scoped()->findOrFail($id);
    }

    /** For every action that changes data */
    private function findOwn(?int $id): Purchase
    {
        abort_unless($this->clientId, 403);

        return $this->find($id);
    }

    /* ---------------------------------------------------------------- */
    /*  Lookups                                                          */
    /* ---------------------------------------------------------------- */

    #[Computed]
    public function suppliers()
    {
        return Supplier::query()->availableTo($this->clientId)
            ->where('is_active', true)->orderBy('name_en')->get(['id', 'code', 'name_en']);
    }

    #[Computed]
    public function locations()
    {
        return (new Purchase)->location()->getRelated()->newQuery()
            ->where('client_id', $this->clientId)->orderBy('name_en')->get();
    }

    #[Computed]
    public function paymentMethods()
    {
        $model = (new Purchase)->payments()->getRelated()->paymentMethod()->getRelated();

        return $model->newQuery()
            ->when(
                Schema::hasColumn($model->getTable(), 'client_id'),
                fn($q) => $q->where(fn($w) => $w->where('client_id', $this->clientId)->orWhereNull('client_id'))
            )
            ->orderBy('name_en')->get();
    }

    private function variantModel()
    {
        return (new Purchase)->items()->getRelated()->variant()->getRelated();
    }

    /** Adjust here if your variant columns are different. */
    #[Computed]
    public function variantResults()
    {
        $term = trim($this->variantSearch);

        if (! $this->clientId || $this->modal !== 'form') {
            return collect();
        }

        $model = $this->variantModel();
        $table = $model->getTable();
        $columns = array_values(array_intersect(
            ['sku', 'barcode', 'code', 'name', 'name_en', 'name_kh'],
            Schema::getColumnListing($table)
        ));
        $hasProduct = method_exists($model, 'product');
        $ownClient = Schema::hasColumn($table, 'client_id');

        // never list variants when we cannot limit them to this client
        if (! $ownClient && ! $hasProduct) {
            return collect();
        }

        $like = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        // only variants that have stock on hand (adjust the names below if yours differ)
        $stockRelation = collect(['stocks', 'stock', 'inventories'])
            ->first(fn($r) => method_exists($model, $r));
        $stockTable = $stockRelation ? $model->{$stockRelation}()->getRelated()->getTable() : null;
        $stockColumns = $stockTable ? Schema::getColumnListing($stockTable) : [];
        $qtyColumn = collect(['quantity', 'qty', 'on_hand', 'available_qty'])
            ->first(fn($c) => in_array($c, $stockColumns));
        $locationId = $this->location_id;

        return $model->newQuery()
            ->when($hasProduct, fn($q) => $q->with('product'))
            ->when(
                $stockRelation && $qtyColumn,
                fn($q) => $q->whereHas($stockRelation, function ($s) use ($qtyColumn, $stockColumns, $locationId) {
                    $s->where($qtyColumn, '>', 0);

                    if ($locationId !== '' && $locationId !== null && in_array('location_id', $stockColumns)) {
                        $s->where('location_id', $locationId);
                    }
                })
            )
            ->when(
                $ownClient,
                fn($q) => $q->where('client_id', $this->clientId),
                fn($q) => $q->whereHas('product', fn($p) => $p->where('client_id', $this->clientId))
            )
            ->when($term !== '', fn($query) => $query->where(function ($q) use ($columns, $hasProduct, $like, $term) {
                $q->whereRaw('1 = 0');
                foreach ($columns as $column) {
                    $q->orWhere($column, $like, "%{$term}%");
                }
                if ($hasProduct) {
                    $q->orWhereHas('product', fn($p) => $p->where('name_en', $like, "%{$term}%"));
                }
            }))
            ->limit(30)->get();
    }

    public function variantLabel($variant): string
    {
        if (! $variant) {
            return '—';
        }

        $name = array_filter([
            $variant->product?->name_en,
            $variant->name_en ?? $variant->name,
        ]);
        $code = $variant->sku ?? $variant->code ?? $variant->barcode;

        return trim(implode(' - ', $name) . ($code ? " ({$code})" : '')) ?: (string) $variant->getKey();
    }

    /** Variant image URL, falling back to the product image; null when neither has one. */
    public function variantImage($variant): ?string
    {
        $path = $variant?->image_url ?? $variant?->product?->image_url;

        return $path ? app(ImageUploadService::class)->url($path) : null;
    }

    #[Computed]
    public function current(): ?Purchase
    {
        return $this->purchaseId
            ? $this->find($this->purchaseId)->load(['supplier', 'location', 'items.variant.product', 'payments.paymentMethod'])
            : null;
    }

    /** Live totals in the form, using the same math as the API */
    #[Computed]
    public function totals(): array
    {
        $lines = array_map(fn($i) => [
            'variant_id' => $i['variant_id'],
            'quantity' => (int) $i['quantity'],
            'unit_cost' => (float) $i['unit_cost'],
            'discount_amount' => (float) $i['discount_amount'],
        ], $this->items);

        try {
            [, $totals] = app(PurchaseService::class)->calculate(
                $lines,
                (float) $this->discount_amount,
                (float) $this->tax_amount,
                (float) $this->exchange_rate,
            );

            return $totals + ['error' => null];
        } catch (StockException $e) {
            return ['subtotal' => 0, 'total' => 0, 'total_base' => 0, 'error' => $e->getMessage()];
        }
    }

    /* ---------------------------------------------------------------- */
    /*  Form                                                             */
    /* ---------------------------------------------------------------- */

    public function updated($property): void
    {
        if (in_array($property, ['search', 'status', 'paymentStatus', 'perPage', 'from', 'to'])) {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        abort_unless($this->clientId, 403);

        $this->closeModal();
        $this->modal = 'form';
    }

    public function edit(int $id): void
    {
        $p = $this->findOwn($id)->load('items.variant.product');

        if ($p->status !== 'draft') {
            $this->toast(__('Only draft purchases can be edited.'), 'error');

            return;
        }

        $this->closeModal();
        $this->purchaseId = $p->id;
        $this->fill($p->only([
            'supplier_id',
            'location_id',
            'supplier_invoice_no',
            'currency',
            'exchange_rate',
            'discount_amount',
            'tax_amount',
            'note',
        ]));
        $this->items = $p->items->map(fn($i) => [
            'variant_id' => $i->variant_id,
            'label' => $this->variantLabel($i->variant),
            'image' => $this->variantImage($i->variant),
            'quantity' => $i->quantity,
            'unit_cost' => $i->unit_cost,
            'discount_amount' => $i->discount_amount,
        ])->all();
        $this->modal = 'form';
    }

    public function addItem(string $variantId): void
    {
        $variant = $this->variantResults->first(fn($v) => (string) $v->getKey() === $variantId);

        if (! $variant) {
            return;
        }

        $index = collect($this->items)->search(fn($i) => $i['variant_id'] === $variantId);

        if ($index !== false) {
            $this->items[$index]['quantity'] = (int) $this->items[$index]['quantity'] + 1;
        } else {
            $this->items[] = [
                'variant_id' => $variantId,
                'label' => $this->variantLabel($variant),
                'image' => $this->variantImage($variant),
                'quantity' => 1,
                'unit_cost' => 0,
                'discount_amount' => 0,
            ];
        }

        $this->variantSearch = '';
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
        $this->resetValidation();
    }

    public function save(PurchaseService $service): void
    {
        abort_unless($this->clientId, 403);

        $request = PurchaseRequest::create('/', 'POST')->setUserResolver(fn() => auth()->user());
        $data = $this->validate($request->rules(), $request->messages());

        $ok = $this->attempt(function () use ($service, $data) {
            DB::transaction(function () use ($service, $data) {
                $rate = (float) ($data['exchange_rate'] ?: 1);

                [$lines, $totals] = $service->calculate(
                    $data['items'],
                    (float) ($data['discount_amount'] ?? 0),
                    (float) ($data['tax_amount'] ?? 0),
                    $rate,
                );

                $header = [
                    'location_id' => $data['location_id'],
                    'supplier_id' => $data['supplier_id'],
                    'supplier_invoice_no' => $data['supplier_invoice_no'] ?: null,
                    'currency' => strtoupper($data['currency'] ?: 'USD'),
                    'exchange_rate' => $rate,
                    'note' => $data['note'] ?: null,
                    ...$totals,
                ];

                if ($this->purchaseId) {
                    $p = $this->scoped()->lockForUpdate()->findOrFail($this->purchaseId);

                    if ($p->status !== 'draft') {
                        throw new StockException('Only draft purchases can be edited.');
                    }

                    $p->update($header);
                    $p->items()->delete();
                } else {
                    $p = Purchase::create($header + [
                        'client_id' => $this->clientId,
                        'purchase_no' => CodeGenerator::generate($this->clientId, 'purchase', 'PO'),
                        'status' => 'draft',
                        'created_by' => auth()->id(),
                    ]);
                }

                $p->items()->createMany($lines);
            });
        }, __('Purchase saved successfully.'));

        if ($ok) {
            $this->closeModal();
        }
    }

    /* ---------------------------------------------------------------- */
    /*  Actions                                                          */
    /* ---------------------------------------------------------------- */

    public function view(int $id): void
    {
        $this->closeModal();
        $this->purchaseId = $this->find($id)->id;
        $this->modal = 'view';
    }

    public function order(int $id, PurchaseService $service): void
    {
        $p = $this->findOwn($id);
        $this->attempt(fn() => $service->order($p), __('Purchase ordered.'));
    }

    public function cancel(int $id, PurchaseService $service): void
    {
        $p = $this->findOwn($id);
        $this->attempt(fn() => $service->cancel($p), __('Purchase cancelled.'));
    }

    public function delete(int $id): void
    {
        $p = $this->findOwn($id);

        if (! in_array($p->status, ['draft', 'cancelled'])) {
            $this->toast(__('Only draft or cancelled purchases can be deleted.'), 'error');

            return;
        }

        $p->delete();
        $this->closeModal();
        $this->toast(__('Purchase deleted successfully.'));
    }

    public function openReceive(int $id): void
    {
        $p = $this->findOwn($id)->load('items');

        $this->closeModal();
        $this->purchaseId = $p->id;
        $this->receiveQty = $p->items->mapWithKeys(fn($i) => [$i->id => $i->quantity - $i->received_qty])->all();
        $this->modal = 'receive';
    }

    public function receive(PurchaseService $service): void
    {
        $p = $this->findOwn($this->purchaseId);
        $this->validate(['receiveQty.*' => ['required', 'integer', 'min:0']]);

        $lines = collect($this->receiveQty)
            ->map(fn($qty, $itemId) => ['item_id' => (int) $itemId, 'quantity' => (int) $qty])
            ->filter(fn($l) => $l['quantity'] > 0)
            ->values()->all();

        // an empty array stays empty, so the service answers "Nothing to receive."
        if ($this->attempt(fn() => $service->receive($p, $lines, auth()->id()), __('Stock received.'))) {
            $this->closeModal();
        }
    }

    public function openPay(int $id): void
    {
        $p = $this->findOwn($id);

        $this->closeModal();
        $this->purchaseId = $p->id;
        $this->payment = [
            'payment_method_id' => '',
            'amount' => round((float) $p->total - (float) $p->paid_amount, 2),
            'currency' => $p->currency,
            'exchange_rate' => '',
            'reference_no' => '',
            'paid_at' => now()->toDateString(),
        ];
        $this->modal = 'pay';
    }

    public function pay(PurchaseService $service): void
    {
        $p = $this->findOwn($this->purchaseId);

        $data = $this->validate([
            'payment.payment_method_id' => ['required', Rules::paymentMethod($this->clientId)],
            'payment.amount' => ['required', 'numeric', 'gt:0'],
            'payment.currency' => ['required', 'string', 'size:3'],
            'payment.exchange_rate' => ['nullable', 'numeric', 'gt:0'],
            'payment.reference_no' => ['nullable', 'string', 'max:255'],
            'payment.paid_at' => ['nullable', 'date'],
        ])['payment'];

        $data['currency'] = strtoupper($data['currency']);

        if ($this->attempt(fn() => $service->pay($p, $data, auth()->id()), __('Payment added.'))) {
            $this->closeModal();
        }
    }

    public function closeModal(): void
    {
        $this->reset([
            'modal',
            'purchaseId',
            'supplier_id',
            'location_id',
            'supplier_invoice_no',
            'currency',
            'exchange_rate',
            'discount_amount',
            'tax_amount',
            'note',
            'items',
            'variantSearch',
            'receiveQty',
            'payment',
        ]);
        $this->resetValidation();
        unset($this->current);
    }

    private function attempt(callable $action, string $success): bool
    {
        try {
            $action();
        } catch (StockException $e) {
            $this->toast($e->getMessage(), 'error');

            return false;
        }

        unset($this->current);
        $this->toast($success);

        return true;
    }

    private function toast(string $message, string $type = 'success'): void
    {
        $this->dispatch('notify', message: $message, type: $type);
    }

    public function render()
    {
        $like = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        $purchases = $this->dated()
            ->with(['supplier', 'location', 'items.variant.product'])->withCount('items')
            ->withSum('items as ordered_qty', 'quantity')
            ->withSum('items as received_total', 'received_qty')
            ->when($this->status !== '', fn($q) => $q->where('status', $this->status))
            ->when($this->paymentStatus !== '', fn($q) => $q->where('payment_status', $this->paymentStatus))
            ->when($this->search !== '', fn($q) => $q->where(fn($w) => $w
                ->where('purchase_no', $like, "%{$this->search}%")
                ->orWhere('supplier_invoice_no', $like, "%{$this->search}%")
                ->orWhereHas('supplier', fn($s) => $s->where('name_en', $like, "%{$this->search}%"))))
            ->latest()
            ->paginate($this->perPage);

        $counts = $this->dated()->selectRaw('status, count(*) as total')
            ->groupBy('status')->pluck('total', 'status');

        // unpaid amount converted to the base currency, so mixed currencies add up
        $due = (float) $this->dated()
            ->whereIn('status', ['ordered', 'partial', 'received'])
            ->sum(DB::raw('(total - paid_amount) * exchange_rate'));

        return view('livewire.purchase.purchase-list', [
            'purchases' => $purchases,
            'counts' => $counts,
            'due' => $due,
            'clientNames' => $this->clientId ? collect() : \App\Models\Client::whereIn('id', $purchases->pluck('client_id')->unique())->pluck('name_en', 'id'),
        ]);
    }
}
