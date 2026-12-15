<?php

namespace App\Livewire\Admin\Sale;

use App\Exceptions\StockException;
use App\Http\Requests\Api\V1\SaleRequest;
use App\Livewire\Concerns\InteractsWithSales;
use App\Models\Customer;
use App\Models\Discount;
use App\Models\Product;
use App\Models\Variant;
use App\Services\SaleService;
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
    use InteractsWithSales;

    #[Locked] public $saleId = null; // set when editing a held sale

    public string $step = 'shop'; // shop | pay

    /* ---------- catalog ---------- */
    public string $productSearch = '';
    public $categoryId = null;
    public $productId = null;
    public int $limit = 24;

    /* ---------- order (same keys as SaleRequest) ---------- */
    public string $customerSearch = '';
    public $customer_id = null;
    public string $currency = 'USD';
    public $exchange_rate = 1;
    public string $coupon_code = '';
    public array $discount = ['type' => '', 'value' => ''];
    public string $note = '';
    public array $items = [];

    /** Inline stock message shown in the cart (works even if the toast is missed) */
    public ?string $stockNotice = null;

    public function mount($sale = null): void
    {
        $this->guardOperator();

        if (! $sale) {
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
    }

    /* ------------------------------------------------------------------ */
    /* catalog                                                             */

    public function updatedProductSearch(): void
    {
        $this->productId = null;
        $this->limit = 24;
    }

    public function selectCategory($id = null): void
    {
        $this->categoryId = $id;
        $this->productId = null;
        $this->limit = 24;
    }

    public function loadMore(): void
    {
        $this->limit += 24;
    }

    /** Step 1: pick a product. A product with one variant goes straight to the cart. */
    public function selectProduct($id): void
    {
        $variants = $this->sellableQuery()->where('product_id', $id)->limit(2)->get();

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

    /** Barcode scanner or Enter key: an exact barcode or SKU goes straight to the cart */
    public function scan(): void
    {
        $code = trim($this->productSearch);

        if ($code === '') {
            return;
        }

        $match = fn($q) => $q->where('barcode', $code)->orWhere('sku', $code);
        $variant = $this->sellableQuery()->where($match)->first();

        if ($variant) {
            $this->addItem($variant->id);
            $this->productSearch = '';
        } elseif ($this->variantQuery()->where($match)->exists()) {
            $this->toast(__('This item is out of stock.'), 'warning');
        }
    }

    /* ------------------------------------------------------------------ */
    /* cart                                                                */

    /** Step 2: pick a variant. Picking it again adds one more (never above the stock). */
    public function addItem($variantId): void
    {
        $this->stockNotice = null;
        $v = $this->sellableQuery()->find($variantId);

        if (! $v) {
            $this->toast(__('This item is out of stock.'), 'warning');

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

    /** A typed quantity (wire:model on the input) is capped to the stock too. */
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

    /** Step 1: ask */
    public function askClear(): void
    {
        $this->confirm('sale-form-clear', __('Remove all items?'), __('The order will be emptied.'), [], true);
    }

    /** Step 2: runs only after the user confirms */
    #[On('sale-form-clear')]
    public function clearCart(): void
    {
        $this->reset('items', 'payments', 'coupon_code', 'discount', 'note');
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
    /* save                                                                */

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
        $this->prefillPayment($quote['total']);
    }

    /** Enter the payment step with one line ready (default method) so Complete works right away. */
    private function prefillPayment(float $total): void
    {
        if ($this->payments) {
            return;
        }

        $default = $this->defaultMethod();

        if ($default) {
            $this->pay($default->id, $total);
        }
    }

    public function backToShop(): void
    {
        $this->step = 'shop';
        $this->reset('payments');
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
        if (! $hold && empty($data['payments'])) {
            $quote = $this->attempt(fn() => $service->quote(auth()->user(), $data));

            if (! $quote) {
                return;
            }

            if ($quote['total'] > 0) {
                $this->addError('payments', __('Choose a payment method first.'));
                $this->toast(__('Choose a payment method first.'), 'error');

                return;
            }
        }

        $sale = $this->attempt(fn() => $this->saleId
            ? $service->update($this->findSale($this->saleId), auth()->user(), $data)
            : $service->create(auth()->user(), $data));

        if (! $sale) {
            return;
        }

        $this->flashToast($sale->status === 'hold'
            ? __('Sale :no saved on hold.', ['no' => $sale->invoice_no])
            : __('Sale :no completed.', ['no' => $sale->invoice_no]));

        $this->redirectRoute('admin.sales.show', $sale->getKey(), navigate: true);
    }

    /* ------------------------------------------------------------------ */
    /* stock                                                               */

    /** Where this sale sells from: the held sale's location, or the open shift's. */
    #[Computed]
    public function stockLocationId()
    {
        return $this->saleId
            ? $this->findSale($this->saleId)->location_id
            : $this->myShift()?->register?->location_id;
    }

    /** The stock of this sale's own location counts. Without a known location, stock anywhere counts. */
    private function inStock($query)
    {
        $locationId = $this->stockLocationId;

        return $query->whereHas('stocks', fn($s) => $s
            ->where('quantity', '>', 0)
            ->when($locationId, fn($q, $id) => $q->where('location_id', $id)));
    }

    /** Units of this variant available at this sale's location. */
    private function availableStock($variantId): int
    {
        $variant = Variant::query()->find($variantId);

        if (! $variant) {
            return 0;
        }

        return (int) $variant->stocks()
            ->when($this->stockLocationId, fn($q, $id) => $q->where('location_id', $id))
            ->sum('quantity');
    }

    /** variant id => units at this location, for the cart rows (one query) */
    private function stockMap(): array
    {
        $location = $this->stockLocationId;
        $ids = array_column($this->items, 'variant_id');

        if (! $ids) {
            return [];
        }

        return Variant::query()
            ->whereIn('id', $ids)
            ->withSum(['stocks as available' => fn($s) => $s
                ->when($location, fn($q, $id) => $q->where('location_id', $id))], 'quantity')
            ->get()
            ->mapWithKeys(fn($v) => [$v->id => (int) $v->available])
            ->all();
    }

    /** Cap a quantity to the stock at this location. Shows "Stock has only N." when it is too high. */
    private function capQuantity($variantId, int $qty): int
    {
        $qty = max(1, $qty);
        $max = $this->availableStock($variantId);

        if ($qty > $max) {
            $message = $max > 0
                ? __('Stock has only :n.', ['n' => $max])
                : __('This item is out of stock.');

            $this->stockNotice = $message;
            $this->toast($message, 'warning');

            return max(1, $max);
        }

        return $qty;
    }

    /* ------------------------------------------------------------------ */
    /* helpers                                                             */

    private function variantQuery()
    {
        return Variant::query()
            ->with(['product', 'color', 'size'])
            ->where('is_active', true)
            ->whereHas('product', fn($q) => $q->where('client_id', $this->scopedClientId)->where('is_active', true));
    }

    /** Only for picking products. quote() keeps using variantQuery(). */
    private function sellableQuery()
    {
        return $this->inStock($this->variantQuery());
    }

    private function productQuery()
    {
        return Product::query()
            ->where('client_id', $this->scopedClientId)
            ->where('is_active', true)
            ->whereHas('variants', fn($q) => $this->inStock($q->where('is_active', true)));
    }

    private function customerQuery()
    {
        return Customer::query()->with('group:id,name_en,discount_type,discount_value,is_active')
            ->where('client_id', $this->scopedClientId);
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

    /** Live totals for the cart. Returns [quote, error message]. */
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

    private function catalog(): array
    {
        $active = fn($q) => $this->inStock($q->where('is_active', true));

        if ($this->productId) {
            $product = $this->productQuery()
                ->with(['category', 'brand', 'variants' => $active, 'variants.color', 'variants.size'])
                ->find($this->productId);

            return ['product' => $product, 'products' => collect(), 'categories' => collect(), 'hasMore' => false];
        }

        $term = '%' . trim($this->productSearch) . '%';

        $products = $this->productQuery()
            ->with(['variants' => $active])
            ->when($this->categoryId, fn($q) => $q->where('category_id', $this->categoryId))
            ->when(trim($this->productSearch) !== '', fn($q) => $q->where(fn($w) => $w
                ->where('name_en', 'ilike', $term)
                ->orWhere('name_kh', 'ilike', $term)
                ->orWhereHas('variants', fn($v) => $v->where('sku', 'ilike', $term)->orWhere('barcode', 'ilike', $term))))
            ->orderBy('name_en')
            ->limit($this->limit + 1)
            ->get();

        $categories = $this->productQuery()->whereNotNull('category_id')
            ->select('category_id')->distinct()->with('category')->get()
            ->pluck('category')->filter()->sortBy('name_en')->values();

        return [
            'product' => null,
            'products' => $products->take($this->limit),
            'categories' => $categories,
            'hasMore' => $products->count() > $this->limit,
        ];
    }

    public function render(SaleService $service)
    {
        [$quote, $quoteError] = $this->quote($service);
        $catalog = $this->catalog();

        $images = $this->variantImages(array_column($this->items, 'variant_id'));

        foreach ($catalog['products'] as $p) {
            $p->image = $this->imageUrl($p->image_url ?: $p->variants->firstWhere('image_url', '!=', null)?->image_url);
        }

        if ($product = $catalog['product']) {
            $product->image = $this->imageUrl($product->image_url);

            foreach ($product->variants as $v) {
                $v->image = $this->imageUrl($v->image_url ?: $product->image_url);
            }
        }

        $summary = $this->paymentSummary($quote['total'] ?? 0, strtoupper($this->currency ?: 'USD'), (float) $this->exchange_rate);
        $methods = $this->paymentMethods();
        $myShift = $this->myShift();

        // why the main button is (not) clickable, so the screen can say it
        $blocker = match (true) {
            ! $myShift => __('Open a cash shift before selling.'),
            ! $this->items => __('Add a product to start.'),
            ! $quote => $quoteError ?: __('The order could not be calculated.'),
            $this->step === 'pay' && $methods->isEmpty() => __('No payment method is set up for this client.'),
            $this->step === 'pay' && ! $this->payments => __('Choose a payment method.'),
            $this->step === 'pay' && $summary['paid'] <= 0 => __('Enter the amount received.'),
            default => null,
        };

        $customerLike = "%{$this->customerSearch}%";

        return view('livewire.admin.sale.sale-form-page', [
            'blocker' => $blocker,
            'canSubmit' => $blocker === null,
            'customerDiscount' => $this->customer_id && $quote ? ($quote['customer_discount'] ?? null) : null,
            'catalog' => $catalog,
            'images' => $images,
            'stock' => $this->stockMap(),
            'quote' => $quote,
            'quoteError' => $quoteError,
            'summary' => $summary,
            'methods' => $methods,
            'myShift' => $myShift,
            'selectedCustomer' => $this->customer_id ? $this->customerQuery()->find($this->customer_id) : null,
            'customerResults' => mb_strlen($this->customerSearch) >= 2
                ? $this->customerQuery()
                ->where(fn($q) => $q
                    ->where('name_en', 'ilike', $customerLike)
                    ->orWhere('phone', 'ilike', $customerLike)
                    ->orWhere('code', 'ilike', $customerLike))
                ->limit(6)->get()
                : collect(),
        ]);
    }
}
