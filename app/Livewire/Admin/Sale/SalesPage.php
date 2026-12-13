<?php

namespace App\Livewire\Admin\Sale;

use App\Exceptions\StockException;
use App\Http\Requests\Api\V1\SaleRequest;
use App\Models\CashShift;
use App\Models\Client;
use App\Models\Customer;
use App\Models\Discount;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Models\Variant;
use App\Services\SaleService;
use App\Support\Rules;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Sales')]
#[Layout('layouts.app')]
class SalesPage extends Component
{
    use WithPagination;

    public string $symbol = '$';

    /* ---------- list filters ---------- */
    #[Url] public string $search = '';
    #[Url] public string $status = '';
    #[Url] public string $paymentFilter = '';
    #[Url] public string $clientFilter = '';
    #[Url] public string $cashierFilter = '';
    #[Url] public string $from = '';
    #[Url] public string $to = '';
    #[Url] public string $location_id = '';
    #[Url] public string $cash_shift_id = '';
    public int $perPage = 10;

    /* ---------- detail ---------- */
    public $viewingId = null;
    public string $reason = '';

    /* ---------- POS form (same keys as SaleRequest) ---------- */
    public bool $showForm = false;
    public $editingId = null;
    public string $productSearch = '';
    public $productId = null;
    public string $customerSearch = '';
    public $customer_id = null;
    public string $currency = 'USD';
    public $exchange_rate = 1;
    public string $coupon_code = '';
    public array $discount = ['type' => '', 'value' => ''];
    public string $note = '';
    public array $items = [];
    public array $payments = [];

    public function mount(): void
    {
        if (! request()->has('from') && ! request()->has('to')) {
            $this->from = $this->to = now()->toDateString();
        }
    }

    public function updated(string $name): void
    {
        if (in_array($name, ['search', 'status', 'paymentFilter', 'clientFilter', 'cashierFilter', 'from', 'to', 'perPage'], true)) {
            $this->resetPage();
        }

        if ($name === 'clientFilter') {
            $this->cashierFilter = '';
        }
    }

    public function today(): void
    {
        $this->from = $this->to = now()->toDateString();
        $this->resetPage();
    }

    public function allDates(): void
    {
        $this->from = $this->to = '';
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'status', 'paymentFilter', 'clientFilter', 'cashierFilter', 'location_id', 'cash_shift_id');
        $this->today();
    }

    /* ------------------------------------------------------------------ */
    /* computed                                                            */

    /** null = platform user (can look, cannot sell) */
    #[Computed]
    public function scopedClientId()
    {
        return auth()->user()->client_id;
    }

    #[Computed]
    public function clients()
    {
        return $this->scopedClientId ? collect() : Client::query()->orderBy('name_en')->get();
    }

    #[Computed]
    public function filterCashiers()
    {
        $client = $this->scopedClientId ?: $this->clientFilter;

        return $client ? User::query()->where('client_id', $client)->orderBy('name_en')->get() : collect();
    }

    /* ------------------------------------------------------------------ */
    /* detail                                                              */

    public function view($id): void
    {
        $this->resetValidation();
        $this->reset('reason', 'payments');
        $this->viewingId = $this->findSale($id)->getKey();
    }

    public function closeView(): void
    {
        $this->resetValidation();
        $this->reset('viewingId', 'reason', 'payments');
    }

    /* ------------------------------------------------------------------ */
    /* POS                                                                 */

    public function create(): void
    {
        $this->guardOperator();
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit($id): void
    {
        $this->guardOperator();
        $sale = $this->findSale($id);

        if ($sale->status !== 'hold') {
            $this->toast(__('Only held sales can be edited.'), 'error');

            return;
        }

        $this->resetForm();

        $this->editingId = $sale->getKey();
        $this->customer_id = $sale->customer_id;
        $this->currency = $sale->currency;
        $this->exchange_rate = (float) $sale->exchange_rate;
        $this->note = (string) $sale->note;

        // update() recalculates the discount from what is sent, so send it back
        if ($sale->discount_source === 'promotion') {
            $this->coupon_code = (string) Discount::query()->whereKey($sale->discount_id)->value('code');
        } elseif ($sale->discount_source === 'manual') {
            $this->discount = ['type' => $sale->discount_type, 'value' => (float) $sale->discount_value];
        }

        $this->items = $sale->items->map(fn($i) => [
            'variant_id' => $i->variant_id,
            'sku' => $i->sku,
            'product' => $i->product_name_en,
            'variant' => $i->variant_name_en,
            'price' => (float) $i->unit_price,
            'quantity' => (int) $i->quantity,
            'discount_type' => $i->discount_type ?? '',
            'discount_value' => $i->discount_type ? (float) $i->discount_value : '',
        ])->values()->all();

        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->resetForm();
    }

    /** Step 1: pick a product. A product with one variant goes straight to the cart. */
    public function selectProduct($id): void
    {
        $variants = $this->variantQuery()->where('product_id', $id)->limit(2)->get();

        if ($variants->count() === 1) {
            $this->addItem($variants->first()->id);

            return;
        }

        $this->productId = $id;
    }

    public function backToProducts(): void
    {
        $this->productId = null;
    }

    /** Step 2: pick a variant. Picking it again adds one more. */
    public function addItem($variantId): void
    {
        $v = $this->variantQuery()->findOrFail($variantId);
        $k = $this->lineIndex($v->id);

        if ($k !== null) {
            $this->items[$k]['quantity'] = (int) $this->items[$k]['quantity'] + 1;

            return;
        }

        $this->items[] = [
            'variant_id' => $v->id,
            'sku' => $v->sku,
            'product' => $v->product->name_en,
            'variant' => $v->name_en,
            'price' => (float) $v->price,
            'quantity' => 1,
            'discount_type' => '',
            'discount_value' => '',
        ];
    }

    public function changeQty(int $index, int $by): void
    {
        if (isset($this->items[$index])) {
            $this->items[$index]['quantity'] = max(1, (int) $this->items[$index]['quantity'] + $by);
        }
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
        $this->resetValidation();
    }

    public function selectCustomer($id): void
    {
        $this->customer_id = $this->customerQuery()->findOrFail($id)->getKey();
        $this->customerSearch = '';
    }

    public function clearCustomer(): void
    {
        $this->customer_id = null;
    }

    public function pay($methodId, $amount = 0): void
    {
        $this->resetValidation('payments');
        $this->payments[] = [
            'payment_method_id' => $methodId,
            'amount' => $amount > 0 ? round((float) $amount, 2) : '',
            'currency' => '',
            'exchange_rate' => '',
            'reference_no' => '',
        ];
    }

    public function removePayment(int $index): void
    {
        unset($this->payments[$index]);
        $this->payments = array_values($this->payments);
        $this->resetValidation();
    }

    public function hold(SaleService $service): void
    {
        $this->save(true, $service);
    }

    public function complete(SaleService $service): void
    {
        $this->save(false, $service);
    }

    private function save(bool $hold, SaleService $service): void
    {
        $this->guardOperator();
        $this->resetValidation();

        $data = $this->validatedPayload($hold);

        // without a payment the service would silently hold the sale
        if (! $hold && ! $this->editingId && empty($data['payments'])) {
            $quote = $this->attempt(fn() => $service->quote(auth()->user(), $data));

            if (! $quote) {
                return;
            }

            if ($quote['total'] > 0) {
                $this->addError('payments', __('Add a payment, or hold the sale.'));

                return;
            }
        }

        $sale = $this->attempt(fn() => $this->editingId
            ? $service->update($this->findSale($this->editingId), auth()->user(), $data)
            : $service->create(auth()->user(), $data));

        if (! $sale) {
            return;
        }

        $this->resetForm();
        $this->viewingId = $sale->getKey();
        $this->toast($sale->status === 'hold'
            ? __('Sale :no saved on hold.', ['no' => $sale->invoice_no])
            : __('Sale :no completed.', ['no' => $sale->invoice_no]));
    }

    /* ------------------------------------------------------------------ */
    /* actions                                                             */

    public function checkout(SaleService $service): void
    {
        $this->guardOperator();
        $sale = $this->findSale($this->viewingId);

        $data = Validator::make(
            ['payments' => $this->cleanPayments()],
            Rules::payments($this->scopedClientId, (float) $sale->total > 0 ? 'required' : 'sometimes'),
        )->validate();

        if ($this->attempt(fn() => $service->checkout($sale, auth()->user(), $data['payments'] ?? []))) {
            $this->reset('payments');
            $this->toast(__('Sale :no completed.', ['no' => $sale->invoice_no]));
        }
    }

    public function voidSale(SaleService $service): void
    {
        $this->guardOperator();
        $this->validate(['reason' => ['required', 'string', 'max:255']]);

        $sale = $this->findSale($this->viewingId);

        if ($this->attempt(fn() => $service->void($sale, auth()->user(), $this->reason))) {
            $this->reset('reason');
            $this->toast(__('Sale :no voided.', ['no' => $sale->invoice_no]));
        }
    }

    public function delete($id): void
    {
        $this->guardOperator();
        $sale = $this->findSale($id);

        if ($sale->status !== 'hold') {
            $this->toast(__('Only held sales can be deleted. Void completed sales instead.'), 'error');

            return;
        }

        $sale->delete();

        $this->reset('viewingId');
        $this->toast(__('Held sale deleted.'));
    }

    /* ------------------------------------------------------------------ */
    /* helpers                                                             */

    private function guardOperator(): void
    {
        abort_unless($this->scopedClientId, 403);
    }

    private function toast(string $message, string $type = 'success'): void
    {
        $this->dispatch('notify', type: $type, message: $message);
    }

    private function attempt(callable $action): mixed
    {
        try {
            return $action();
        } catch (StockException $e) {
            $this->toast($e->getMessage(), 'error');

            return null;
        }
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->reset(
            'showForm',
            'editingId',
            'viewingId',
            'productSearch',
            'productId',
            'customerSearch',
            'customer_id',
            'currency',
            'exchange_rate',
            'coupon_code',
            'discount',
            'note',
            'items',
            'payments'
        );
    }

    private function lineIndex($variantId): ?int
    {
        foreach ($this->items as $k => $item) {
            if ($item['variant_id'] === $variantId) {
                return $k;
            }
        }

        return null;
    }

    private function findSale($id): Sale
    {
        return $this->saleQuery()->findOrFail($id);
    }

    private function saleQuery()
    {
        return Sale::query()->when($this->scopedClientId, fn($q, $client) => $q->where('client_id', $client));
    }

    private function variantQuery()
    {
        return Variant::query()
            ->with('product')
            ->where('is_active', true)
            ->whereHas('product', fn($q) => $q->where('client_id', $this->scopedClientId));
    }

    private function customerQuery()
    {
        return Customer::query()->where('client_id', $this->scopedClientId);
    }

    private function payload(bool $hold): array
    {
        return [
            'hold' => $hold,
            'customer_id' => $this->customer_id ?: null,
            'currency' => strtoupper($this->currency),
            'exchange_rate' => $this->exchange_rate,
            'coupon_code' => trim($this->coupon_code) ?: null,
            'discount' => $this->discount['type'] ? $this->discount : null,
            'note' => $this->note ?: null,
            'items' => array_map(fn($i) => [
                'variant_id' => $i['variant_id'],
                'quantity' => $i['quantity'],
                'discount_type' => $i['discount_type'] ?: null,
                'discount_value' => $i['discount_type'] && $i['discount_value'] !== '' ? $i['discount_value'] : null,
            ], $this->items),
        ];
    }

    /** Validate with the same rules and messages as the API */
    private function validatedPayload(bool $hold): array
    {
        $payload = $this->payload($hold);

        if (! $hold && $this->payments) {
            $payload['payments'] = $this->cleanPayments();
        }

        $request = new SaleRequest();
        $request->setUserResolver(fn() => auth()->user());
        $request->merge($payload);

        return Validator::make($payload, $request->rules(), $request->messages())->validate();
    }

    /** Drop empty fields so the service falls back to the sale currency and rate */
    private function cleanPayments(): array
    {
        return array_map(function ($p) {
            $p = array_filter($p, fn($v) => $v !== '' && $v !== null);

            if (isset($p['currency'])) {
                $p['currency'] = strtoupper($p['currency']);
            }

            return $p;
        }, $this->payments);
    }

    /** Live totals for the cart. Returns [quote, error message]. */
    private function quote(SaleService $service): array
    {
        if (! $this->showForm || ! $this->items) {
            return [null, null];
        }

        $data = $this->payload(true);
        $owned = $this->variantQuery()->whereIn('id', array_column($data['items'], 'variant_id'))->pluck('id')->all();

        $data['items'] = array_values(array_map(
            fn($i) => [...$i, 'quantity' => max(1, (int) $i['quantity']), 'discount_value' => (float) $i['discount_value']],
            array_filter($data['items'], fn($i) => in_array($i['variant_id'], $owned)),
        ));
        $data['customer_id'] = $this->customer_id ? $this->customerQuery()->find($this->customer_id)?->getKey() : null;

        if ($data['discount']) {
            $data['discount']['value'] = (float) $data['discount']['value'];
        }

        try {
            $location = $this->editingId ? $this->findSale($this->editingId)->location_id : null;

            return [$service->quote(auth()->user(), $data, $location), null];
        } catch (StockException $e) {
            return [null, $e->getMessage()];
        }
    }

    /** Product cards (step 1) and the variants of the chosen product (step 2) */
    private function catalog(): array
    {
        $empty = ['products' => collect(), 'product' => null, 'variants' => collect()];

        if (! $this->showForm) {
            return $empty;
        }

        if ($this->productId) {
            return [
                ...$empty,
                'product' => Product::query()->where('client_id', $this->scopedClientId)->find($this->productId),
                'variants' => $this->variantQuery()->where('product_id', $this->productId)->orderBy('name_en')->get(),
            ];
        }

        $term = '%' . trim($this->productSearch) . '%';

        $products = Product::query()
            ->where('client_id', $this->scopedClientId)
            ->whereIn('id', Variant::query()->where('is_active', true)->select('product_id'))
            ->when(trim($this->productSearch) !== '', fn($q) => $q->where(fn($w) => $w
                ->where('name_en', 'like', $term)
                ->orWhere('name_kh', 'like', $term)
                ->orWhereIn('id', Variant::query()->where('sku', 'like', $term)->select('product_id'))))
            ->orderBy('name_en')
            ->limit(24)
            ->get();

        $byProduct = $this->variantQuery()->whereIn('product_id', $products->pluck('id'))->get()->groupBy('product_id');

        foreach ($products as $p) {
            $list = $byProduct->get($p->id, collect());
            $p->variant_count = $list->count();
            $p->min_price = (float) $list->min('price');
        }

        return [...$empty, 'products' => $products];
    }

    public function render(SaleService $service)
    {
        $client = $this->scopedClientId ?: $this->clientFilter;
        $term = "%{$this->search}%";

        // everything except status, so the tiles keep their counts
        $base = $this->saleQuery()
            ->when(! $this->scopedClientId && $this->clientFilter, fn($q) => $q->where('client_id', $this->clientFilter))
            ->when($this->cashierFilter, fn($q) => $q->where('created_by', $this->cashierFilter))
            ->when($this->paymentFilter, fn($q) => $q->where('payment_status', $this->paymentFilter))
            ->when($this->location_id, fn($q) => $q->where('location_id', $this->location_id))
            ->when($this->cash_shift_id, fn($q) => $q->where('cash_shift_id', $this->cash_shift_id))
            ->when($this->from, fn($q) => $q->whereDate('sold_at', '>=', $this->from))
            ->when($this->to, fn($q) => $q->whereDate('sold_at', '<=', $this->to))
            ->when($this->search !== '', fn($q) => $q->where(fn($w) => $w
                ->where('invoice_no', 'like', $term)
                ->orWhereIn('customer_id', Customer::query()
                    ->when($client, fn($c) => $c->where('client_id', $client))
                    ->where(fn($c) => $c->where('name_en', 'like', $term)->orWhere('phone', 'like', $term))
                    ->select('id'))));

        $stats = [
            'total' => (clone $base)->count(),
            'completed' => (clone $base)->where('status', 'completed')->count(),
            'hold' => (clone $base)->where('status', 'hold')->count(),
            'void' => (clone $base)->where('status', 'void')->count(),
            'revenue' => (float) (clone $base)->where('status', 'completed')->sum('total_base'),
        ];

        $sales = $base
            ->when($this->status, fn($q) => $q->where('status', $this->status))
            ->with('customer')->withCount('items')
            ->orderByDesc('sold_at')->orderByDesc('id')
            ->paginate($this->perPage);

        $viewing = $this->viewingId
            ? $this->saleQuery()->with(['customer', 'items', 'payments.paymentMethod'])->find($this->viewingId)
            : null;

        [$quote, $quoteError] = $this->quote($service);

        $names = $sales->getCollection()->pluck('created_by')->push($viewing?->created_by)->filter()->unique();

        return view('livewire.admin.sale.sales-page', [
            'sales' => $sales,
            'stats' => $stats,
            'viewing' => $viewing,
            'quote' => $quote,
            'quoteError' => $quoteError,
            'catalog' => $this->catalog(),
            'cashierNames' => User::query()->whereIn('id', $names)->pluck('name_en', 'id'),
            'myShift' => $this->scopedClientId
                ? CashShift::withoutGlobalScopes()->with('register')
                ->where('cashier_id', auth()->id())->where('status', 'open')->first()
                : null,
            'selectedCustomer' => $this->showForm && $this->customer_id ? $this->customerQuery()->find($this->customer_id) : null,
            'customerResults' => $this->showForm && mb_strlen($this->customerSearch) >= 2
                ? $this->customerQuery()
                ->where(fn($q) => $q
                    ->where('name_en', 'like', "%{$this->customerSearch}%")
                    ->orWhere('phone', 'like', "%{$this->customerSearch}%")
                    ->orWhere('code', 'like', "%{$this->customerSearch}%"))
                ->limit(6)->get()
                : collect(),
            'methods' => $this->scopedClientId
                ? PaymentMethod::query()->where('client_id', $this->scopedClientId)->get()
                : collect(),
        ]);
    }
}
