<?php

namespace App\Livewire\Admin\Sale;

use App\Exceptions\StockException;
use App\Http\Requests\Api\V1\SaleRequest;
use App\Livewire\Concerns\InteractsWithSales;
use App\Livewire\Concerns\PaysInKhr;
use App\Models\Customer;
use App\Models\Discount;
use App\Models\Product;
use App\Models\Stock;
use App\Models\Variant;
use App\Services\LowStockTelegramMessage;
use App\Services\SaleService;
use App\Services\SaleTelegramMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Sell')]
#[Layout('layouts.app')]
class SaleFormPage extends Component
{
    use InteractsWithSales, PaysInKhr, \App\Livewire\Concerns\HandlesComboAndTax;

    #[Locked] public ?int $quotationId = null;

    #[Locked] public $saleId = null;

    public string $step = 'shop'; // shop | pay

    /* ---------- catalog ---------- */
    public string $productSearch = '';
    public $categoryId = null;
    public string $typeFilter = ''; // '', '0', '1', '2'
    public $productId = null;
    public string $variantSearch = '';
    public string $variantColorId = '';
    public int $limit = 24;

    /* ---------- order ---------- */
    public string $customerSearch = '';
    public $customer_id = null;
    public string $currency = 'USD';
    public $exchange_rate = 1;
    public string $coupon_code = '';
    // default type is percent. An empty value means "no discount".
    public array $discount = ['type' => 'percent', 'value' => ''];
    public string $note = '';
    public array $items = [];

    /** Payment mode on step 2: 'full' | 'partial' | 'due' */
    public string $payMode = 'full';

    public ?string $stockNotice = null;

    public function selectDefaultCustomer(): void
    {
        $this->customer_id = $this->customerQuery()
            ->where('is_default', true)
            ->value('id');
        $this->customerSearch = '';
    }

    public function mount($sale = null): void
    {
        $this->guardOperator();

        if (! $sale) {
            $this->selectDefaultCustomer();
            $this->loadQuotation();

            return;
        }

        $sale = $this->findSale($sale);

        if ($sale->status !== 'hold') {
            $this->flashToast(__('Only held sales can be edited.'), 'error');
            $this->redirectRoute('admin.sales.show', $sale->getKey(), navigate: true);

            return;
        }

        $this->saleId = $sale->getKey();
        $this->customer_id = $sale->customer_id;
        $this->currency = $sale->currency;
        $this->exchange_rate = (float) $sale->exchange_rate;
        $this->note = (string) $sale->note;

        if ($sale->discount_source === 'promotion') {
            $this->coupon_code = (string) Discount::query()->whereKey($sale->discount_id)->value('code');
        } elseif ($sale->discount_source === 'manual') {
            $this->discount = [
                'type' => $sale->discount_type ?: 'percent',
                'value' => (float) $sale->discount_value,
            ];
        }

        $this->items = $sale->items->map(fn($i) => [
            'variant_id' => $i->variant_id,
            'sku' => $i->sku,
            'product' => db_translation($i, 'product_name'),
            'variant' => db_translation($i, 'variant_name'),
            'price' => (float) $i->unit_price,
            'quantity' => (int) $i->quantity,
            'discount_type' => $i->discount_type ?: 'percent',
            'discount_value' => $i->discount_type ? (float) $i->discount_value : '',
        ])->values()->all();
    }

    public function updatedProductSearch(): void
    {
        $this->productId = null;
        $this->variantSearch = '';
        $this->variantColorId = '';
        $this->limit = 24;
    }

    public function selectCategory($id = null): void
    {
        $this->categoryId = $id;
        $this->productId = null;
        $this->variantSearch = '';
        $this->variantColorId = '';
        $this->limit = 24;
    }

    public function selectType(string $type = ''): void
    {
        $this->typeFilter = $type;
        $this->productId = null;
        $this->variantSearch = '';
        $this->variantColorId = '';
        $this->limit = 24;
    }

    public function loadMore(): void
    {
        $this->limit += 24;
    }

    public function selectProduct($id): void
    {
        $variants = $this->variantQuery()->where('product_id', $id)->get();

        if ($variants->count() === 1) {
            $v = $variants->first();
            if ($this->openCombo($v)) {
                return;
            }
            if ($this->availableStock($v->id) <= 0) {
                $this->toast('warning', __(':name is out of stock.', ['name' => $v->product->name_en]));

                return;
            }
            $this->addItem($v->id);

            return;
        }

        $this->productId = $id;
        $this->variantSearch = '';
        $this->variantColorId = '';
    }

    public function backToProducts(): void
    {
        $this->productId = null;
        $this->variantSearch = '';
        $this->variantColorId = '';
    }

    public function scan(): void
    {
        $code = trim($this->productSearch);
        if ($code === '') {
            return;
        }

        $match = fn($q) => $q->where('barcode', $code)->orWhere('sku', $code);
        $variant = $this->variantQuery()->where($match)->first();

        if ($variant) {
            if ($this->availableStock($variant->id) <= 0) {
                $this->toast('warning', __(':name is out of stock.', ['name' => $variant->product->name_en]));

                return;
            }
            $this->addItem($variant->id);
            $this->productSearch = '';
        }
    }

    /* ------------------------------------------------------------------ */
    /* cart                                                                */

    public function addItem($variantId): void
    {
        $this->stockNotice = null;
        $v = $this->variantQuery()->find($variantId);

        if (! $v || $this->availableStock($v->id) <= 0) {
            $this->toast('warning', __('This item is out of stock.'));

            return;
        }

        foreach ($this->items as $k => $item) {
            if ($item['variant_id'] === $v->id) {
                $this->items[$k]['quantity'] = $this->capQuantity($v->id, (int) $item['quantity'] + 1);

                return;
            }
        }

        $this->items[] = [
            'variant_id' => $v->id,
            'sku' => $v->sku,
            'product' => db_translation($v->product, 'name'),
            'variant' => db_translation($v, 'name'),
            'price' => (float) $v->price,
            'quantity' => 1,
            'discount_type' => 'percent',
            'discount_value' => '',
        ];
    }

    public function changeQty(int $index, int $by): void
    {
        $this->stockNotice = null;
        if (! isset($this->items[$index])) {
            return;
        }

        $item = $this->items[$index];
        $this->items[$index]['quantity'] = $this->capQuantity(
            $item['variant_id'],
            (int) $item['quantity'] + $by
        );
    }

    public function updatedItems($value, $key): void
    {
        $this->stockNotice = null;
        [$index, $field] = array_pad(explode('.', (string) $key), 2, null);

        if ($field !== 'quantity' || ! isset($this->items[$index])) {
            return;
        }

        $this->items[$index]['quantity'] = $this->capQuantity(
            $this->items[$index]['variant_id'],
            (int) $value
        );
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
        $this->resetValidation();
    }

    public function askClear(): void
    {
        $this->confirm('sale-form-clear', __('Remove all items?'), __('The order will be emptied.'), [], true);
    }

    #[On('sale-form-clear')]
    public function clearCart(): void
    {
        // reset('discount') goes back to the default: percent, empty value
        $this->reset('items', 'payments', 'khrReceived', 'changeUsd', 'changeKhr', 'coupon_code', 'discount', 'note');
        $this->payMode = 'full';
        $this->selectDefaultCustomer();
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

    /* ------------------------------------------------------------------ */
    /* payment modes (Full / Partial / Pay Later Due)                      */

    public function goToPayment(SaleService $service): void
    {
        $this->resetValidation();
        $data = $this->validatedPayload(true);

        $quote = $this->attempt(fn() => $service->quote(auth()->user(), $data));
        if (! $quote) {
            return;
        }

        if ($quote['total'] <= 0) {
            $this->save(false, $service);

            return;
        }

        $this->step = 'pay';
        $this->setPayMode('full', (float) $quote['total']);
    }

    public function setPayMode(string $mode, float $total): void
    {
        $this->payMode = $mode;
        $this->reset('khrReceived', 'changeUsd', 'changeKhr');
        $this->resetValidation();

        if ($mode === 'due') {
            $this->reset('payments');

            return;
        }

        $methodId = $this->payments[0]['payment_method_id'] ?? $this->defaultMethod()?->id;
        if (! $methodId) {
            return;
        }

        $amount = $mode === 'partial' ? round($total / 2, 2) : $total;
        $this->pay($methodId, $amount);
    }

    public function backToShop(): void
    {
        $this->step = 'shop';
        $this->payMode = 'full';
        $this->reset('payments', 'khrReceived', 'changeUsd', 'changeKhr');
        $this->resetValidation();
    }

    private const QUOTE_FIELDS = ['items', 'customer_id', 'tax_id', 'coupon_code', 'discount', 'note'];

    private function loadQuotation(): void
    {
        $row = DB::table('quotations')->where('client_id', $this->scopedClientId)
            ->where('status', 'open')->find((int) request('quotation'));

        if ($row) {
            $this->quotationId = $row->id;
            $this->fill(json_decode($row->data, true));
        }
    }

    public function saveQuotation(SaleService $service): void
    {
        $this->guardOperator();
        $data = $this->validatedPayload(true);
        $quote = $this->attempt(fn() => $service->quote(auth()->user(), $data));
        if (! $quote || $this->missingChoices()) {
            return;
        }

        DB::table('quotations')->insert([
            'client_id' => $this->scopedClientId,
            'customer_id' => $this->customer_id ?: null,
            'quote_no' => 'QT-' . now()->format('ymd-His'),
            'total' => $quote['total'],
            'data' => json_encode($this->only(self::QUOTE_FIELDS)),
            'valid_until' => now()->addDays(15),
            'created_by' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->flashToast(__('Quotation saved.'));
        $this->redirectRoute('admin.quotations', navigate: true);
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

        $isDue = ! $hold && $this->payMode === 'due';

        $data = $this->validatedPayload($hold || $isDue);
        $data['hold'] = $hold;
        $data['pay_mode'] = $isDue ? 'due' : $this->payMode;

        if ($isDue) {
            $data['payments'] = [];
        } elseif (! $hold && empty($data['payments'])) {
            $quote = $this->attempt(fn() => $service->quote(auth()->user(), $data));
            if (! $quote) {
                return;
            }

            if ($quote['total'] > 0) {
                $this->addError('payments', __('Enter a payment amount or switch to Pay Later (Due).'));
                $this->toast('error', __('Enter a payment amount or switch to Pay Later (Due).'));

                return;
            }
        }

        $sale = $this->attempt(function () use ($service, $data, $hold) {
            if ($this->saleId) {
                $updated = $service->update($this->findSale($this->saleId), auth()->user(), $data);

                return $hold
                    ? $updated
                    : $service->checkout($updated, auth()->user(), $data['payments'] ?? [], $data['pay_mode']);
            }

            return $service->create(auth()->user(), $data);
        });

        if (! $sale) {
            return;
        }

        if ($this->quotationId) {
            DB::table('quotations')->where('id', $this->quotationId)->where('client_id', $this->scopedClientId)->update(['status' => 'converted', 'updated_at' => now()]);
        }

        $this->flashToast($sale->status === 'hold'
            ? __('Sale :no saved on hold.', ['no' => $sale->invoice_no])
            : __('Sale :no completed.', ['no' => $sale->invoice_no]));

        // held sales are not sales yet: no notification
        if ($sale->status !== 'hold') {
            SaleTelegramMessage::send($sale, 'sale');
            LowStockTelegramMessage::send($sale);
        }

        $this->redirectRoute('admin.sales.show', $sale->getKey(), navigate: true);
    }

    #[Computed]
    public function stockLocationId()
    {
        return $this->saleId
            ? $this->findSale($this->saleId)->location_id
            : $this->myShift()?->register?->location_id;
    }

    private function availableStock($variantId): int
    {
        $variant = Variant::with('product.comboItems.variant.product')->find($variantId);
        if (! $variant || ! $variant->product) {
            return 0;
        }

        $type = (int) ($variant->product->type ?? 0);

        if ($type === 1) {
            return 999999; // Service
        }

        $locationId = $this->stockLocationId;

        if ($type === 2) {
            return $this->comboSets($variant, $locationId);
        }

        return (int) Stock::withoutGlobalScopes()
            ->where('variant_id', $variant->id)
            ->when($locationId, fn($q) => $q->where('location_id', $locationId))
            ->sum('quantity');
    }

    private function stockMap(): array
    {
        $map = [];
        foreach ($this->items as $item) {
            $map[$item['variant_id']] = $this->availableStock($item['variant_id']);
        }

        return $map;
    }

    private function capQuantity($variantId, int $qty): int
    {
        $qty = max(1, $qty);
        $max = $this->availableStock($variantId);

        if ($qty > $max) {
            $message = $max > 0
                ? __('Stock has only :n.', ['n' => $max])
                : __('This item is out of stock.');

            $this->stockNotice = $message;
            $this->toast('warning', $message);

            return max(1, $max);
        }

        return $qty;
    }

    private function variantQuery()
    {
        return Variant::query()
            ->with(['product', 'color', 'size'])
            ->where('is_active', true)
            ->whereHas('product', fn($q) => $q->where('client_id', $this->scopedClientId)->where('is_active', true));
    }

    private function productQuery()
    {
        return Product::query()
            ->where('client_id', $this->scopedClientId)
            ->where('is_active', true)
            ->whereHas('variants', fn($q) => $q->where('is_active', true));
    }

    private function customerQuery()
    {
        return Customer::query()
            ->with('group:id,name_en,name_kh,discount_type,discount_value,is_active')
            ->where('client_id', $this->scopedClientId)
            ->where('is_active', true);
    }

    private function payload(bool $hold): array
    {
        $orderValue = (float) ($this->discount['value'] ?: 0);

        return [
            'hold' => $hold,
            'customer_id' => $this->customer_id ?: null,
            'currency' => strtoupper($this->currency),
            'tax_id' => $this->tax_id ?: null,
            'exchange_rate' => $this->exchange_rate,
            'coupon_code' => trim($this->coupon_code) ?: null,
            'discount' => ($this->discount['type'] && $orderValue > 0)
                ? ['type' => $this->discount['type'], 'value' => $orderValue]
                : null,
            'note' => $this->note ?: null,
            'items' => array_map(function ($i) {
                $value = (float) ($i['discount_value'] ?: 0);
                $has = $i['discount_type'] && $value > 0;

                return [
                    'variant_id' => $i['variant_id'],
                    'quantity' => $i['quantity'],
                    'choices' => $i['choices'] ?? [],
                    'discount_type' => $has ? $i['discount_type'] : null,
                    'discount_value' => $has ? $value : null,
                ];
            }, $this->items),
        ];
    }

    private function validatedPayload(bool $skipPayments): array
    {
        $payload = $this->payload($skipPayments);

        // USD row + riel row
        if (! $skipPayments && $this->payMode !== 'due') {
            $rows = $this->withKhr($this->payments ? $this->cleanPayments() : []);
            if ($rows) {
                $payload['payments'] = $rows;
            }
        }

        $request = new SaleRequest();
        $request->setUserResolver(fn() => auth()->user());
        $request->merge($payload);

        $rules = $request->rules();
        $rules['tax_id'] = ['nullable', 'integer'];
        $rules['items.*.choices'] = ['nullable', 'array'];

        // Allow all active product types (Standard, Service, Combo) owned by this client
        $rules['items.*.variant_id'] = ['required', 'uuid', 'exists:variants,id', 'distinct'];

        if ($skipPayments) {
            foreach (array_keys($rules) as $key) {
                if ($key === 'payments' || str_starts_with($key, 'payments.')) {
                    unset($rules[$key]);
                }
            }
        }

        try {
            $data = Validator::make($payload, $rules, $request->messages())->validate();
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->toast('error', $e->validator->errors()->first());

            throw $e;
        }

        if (! $skipPayments && isset($payload['payments'])) {
            $data['payments'] = $payload['payments']; // keep currency on every row
        }

        return $data;
    }

    private function quote(SaleService $service): array
    {
        if (! $this->items) {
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
            $location = $this->saleId ? $this->findSale($this->saleId)->location_id : null;

            return [$service->quote(auth()->user(), $data, $location), null];
        } catch (StockException $e) {
            return [null, $e->getMessage()];
        }
    }

    /** Services, plus products and combos that have stock at this shift's location. */
    private function sellableQuery()
    {
        $inStock = Stock::withoutGlobalScopes()
            ->when($this->stockLocationId, fn ($q, $id) => $q->where('location_id', $id))
            ->groupBy('variant_id')->havingRaw('SUM(quantity) > 0')->pluck('variant_id')->all();

        $combos = $this->variantQuery()->whereHas('product', fn ($q) => $q->where('type', 2))->get()
            ->filter(fn ($v) => $this->availableStock($v->id) > 0)->pluck('product_id')->all();

        return $this->productQuery()->where(fn ($q) => $q
            ->where('type', 1)
            ->orWhereIn('id', $combos)
            ->orWhere(fn ($s) => $s
                ->where(fn ($t) => $t->whereNull('type')->orWhere('type', 0))
                ->whereHas('variants', fn ($v) => $v->where('is_active', true)->whereIn('id', $inStock))));
    }

    private function catalog(): array
    {
        $active = fn($q) => $q->where('is_active', true);

        if ($this->productId) {
            $product = $this->sellableQuery()
                ->with(['category', 'brand', 'variants' => $active, 'variants.color', 'variants.size'])
                ->find($this->productId);

            return ['product' => $product, 'products' => collect(), 'categories' => collect(), 'hasMore' => false];
        }

        $term = '%' . trim($this->productSearch) . '%';

        $products = $this->sellableQuery()
            ->with(['variants' => $active])
            ->when($this->categoryId, fn($q) => $q->where('category_id', $this->categoryId))
            ->when($this->typeFilter !== '', fn($q) => $q->where('type', (int) $this->typeFilter))
            ->when(trim($this->productSearch) !== '', fn($q) => $q->where(fn($w) => $w
                ->where('name_en', 'ilike', $term)
                ->orWhere('name_kh', 'ilike', $term)
                ->orWhereHas('variants', fn($v) => $v->where('sku', 'ilike', $term)->orWhere('barcode', 'ilike', $term))))
            ->orderBy('name_en')
            ->limit($this->limit + 1)
            ->get();

        $categories = $this->sellableQuery()->whereNotNull('category_id')
            ->select('category_id')->distinct()->with('category')->get()
            ->pluck('category')->filter()->sortBy('name_en')->values();

        return [
            'product' => null,
            'products' => $products->take($this->limit),
            'categories' => $categories,
            'hasMore' => $products->count() > $this->limit,
        ];
    }

    #[On('sales-delete')]
    public function delete($id, SaleService $service): void
    {
        $this->guardOperator();
        $sale = $this->findSale($id);

        if ($sale->status !== 'hold') {
            $this->toast('error', __('Only held sales can be deleted.'));

            return;
        }

        // deleteHold() returns nothing, so report success from inside the attempt
        $deleted = $this->attempt(function () use ($service, $sale) {
            $service->deleteHold($sale, auth()->user());

            return true;
        });

        if ($deleted) {
            $this->toast('success', __('Held sale deleted and stock returned.'));
        }
    }

    public function render(SaleService $service)
    {
        [$quote, $quoteError] = $this->quote($service);
        $catalog = $this->catalog();

        $images = $this->variantImages(array_column($this->items, 'variant_id'));

        foreach ($catalog['products'] as $p) {
            $firstVar = $p->variants->first(fn($v) => $v->image_url || $v->image_link);
            $p->image = $this->resolveImage($p->image_url, $p->image_link)
                ?: ($firstVar ? $this->resolveImage($firstVar->image_url, $firstVar->image_link) : null);

            $type = (int) ($p->type ?? 0);
            $p->available_stock = $type === 1
                ? null
                : $p->variants->sum(fn($v) => $this->availableStock($v->id));
        }

        $variantColors = collect();
        $variantGroups = collect();

        if ($product = $catalog['product']) {
            $product->image = $this->resolveImage($product->image_url, $product->image_link);

            foreach ($product->variants as $v) {
                $v->image = $this->resolveImage($v->image_url, $v->image_link) ?: $product->image;
                $v->available_stock = (int) ($product->type ?? 0) === 1
                    ? null
                    : $this->availableStock($v->id);
            }

            $variantColors = $product->variants
                ->pluck('color')
                ->filter()
                ->unique('id')
                ->sortBy('name_en')
                ->values();

            $vTerm = mb_strtolower(trim($this->variantSearch));
            $filtered = $product->variants->filter(function ($v) use ($vTerm) {
                // sold-out sizes stay hidden; services have no stock
                if ($v->available_stock !== null && $v->available_stock <= 0) {
                    return false;
                }
                if ($this->variantColorId === 'none' && $v->color_id !== null) {
                    return false;
                }
                if ($this->variantColorId !== '' && $this->variantColorId !== 'none' && (string) $v->color_id !== $this->variantColorId) {
                    return false;
                }
                if ($vTerm === '') {
                    return true;
                }

                $haystack = mb_strtolower(implode(' ', array_filter([
                    $v->sku,
                    $v->barcode,
                    $v->name_en,
                    $v->name_kh,
                    $v->size?->name_en,
                    $v->color?->name_en,
                ])));

                return str_contains($haystack, $vTerm);
            });

            $variantGroups = $filtered
                ->sortBy(fn($v) => ($v->color?->name_en ?? 'zzz') . '|' . ($v->size?->name_en ?? $v->name_en))
                ->groupBy(fn($v) => $v->color_id ? (string) $v->color_id : 'none');
        }

        // USD + KHR together
        $summary = $this->tender((float) ($quote['total'] ?? 0), strtoupper($this->currency ?: 'USD'));
        $methods = $this->paymentMethods();
        $myShift = $this->myShift();

        $blocker = match (true) {
            ! $myShift => __('Open a cash shift before selling.'),
            ! $this->items => __('Add a product to start.'),
            $this->missingChoices() => __('Choose the size for each combo item.'),
            ! $quote => $quoteError ?: __('The order could not be calculated.'),
            $this->step === 'pay' && $this->payMode !== 'due' && $methods->isEmpty() => __('No payment method is set up for this client.'),
            $this->step === 'pay' && $this->payMode !== 'due' && ! $this->payments => __('Choose a payment method.'),
            $this->step === 'pay' && $this->payMode !== 'due' && $summary['paid'] <= 0 => __('Enter the amount received (e.g. $10 for partial pay).'),
            default => null,
        };

        $customerTerm = trim($this->customerSearch);
        $customerLike = "%{$customerTerm}%";

        return view('livewire.admin.sale.sale-form-page', [
            'blocker' => $blocker,
            ...$this->comboViewData(),
            'canSubmit' => $blocker === null,
            'customerDiscount' => $this->customer_id && $quote ? ($quote['customer_discount'] ?? null) : null,
            'catalog' => $catalog,
            'variantColors' => $variantColors,
            'variantGroups' => $variantGroups,
            'images' => $images,
            'stock' => $this->stockMap(),
            'quote' => $quote,
            'quoteError' => $quoteError,
            'summary' => $summary,
            'methods' => $methods,
            'myShift' => $myShift,
            'defaultCustomer' => $this->customerQuery()->where('is_default', true)->first(['id', 'name_en', 'name_kh', 'phone']),
            'selectedCustomer' => $this->customer_id
                ? Customer::query()
                ->with('group:id,name_en,name_kh,discount_type,discount_value,is_active')
                ->where('client_id', $this->scopedClientId)
                ->find($this->customer_id)
                : null,
            'customerResults' => $customerTerm !== ''
                ? $this->customerQuery()
                ->where(fn($q) => $q
                    ->where('name_en', 'ilike', $customerLike)
                    ->orWhere('name_kh', 'ilike', $customerLike)
                    ->orWhere('phone', 'ilike', $customerLike)
                    ->orWhere('code', 'ilike', $customerLike))
                ->orderByDesc('is_default')
                ->orderBy('name_en')
                ->limit(8)
                ->get()
                : collect(),
        ]);
    }
}
