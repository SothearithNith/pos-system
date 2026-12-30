<?php

namespace App\Livewire\Admin\Purchase;

use App\Exceptions\StockException;
use App\Http\Requests\Api\V1\PurchaseRequest;
use App\Livewire\Concerns\UsesExchangeRate;
use App\Livewire\Concerns\WithAlerts;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Stock;
use App\Models\Supplier;
use App\Models\Tax;
use App\Models\Variant;
use App\Services\CodeGenerator;
use App\Services\ImageUploadService;
use App\Services\PurchaseService;
use App\Support\NoteHtml;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Purchase')]
class PurchaseForm extends Component
{
    use WithFileUploads, UsesExchangeRate, WithAlerts;

    #[Locked]
    public ?int $purchaseId = null;

    public $supplier_id = '';
    public $location_id = '';
    public $supplier_invoice_no = '';
    public $currency = 'USD';
    public $exchange_rate = 1;   // to base currency, worked out from khrRate
    public $khrRate = '';        // 1 USD = ? KHR
    public $discount_amount = '';
    public $tax_amount = '';      // worked out from the selected tax
    public $discount_type = 'fixed';
    public $discount_value = '';
    public $tax_id = '';
    public string $note = '';
    public array $items = [];

    public $invoiceFile = null;
    public ?string $existingInvoiceFile = null;
    public bool $removeInvoiceFile = false;

    public string $productSearch = '';
    #[Locked]
    public ?string $pickerId = null;
    public array $pickerQty = [];

    public function mount(?int $purchase = null): void
    {
        abort_unless($this->clientId, 403);

        $rate = $this->latestRate();
        $this->khrRate = $rate ? (float) $rate->usd_to_khr : '';

        if (! $purchase) {
            $this->currency = $this->baseCurrency();
            $this->tax_id = (string) ($this->taxes->firstWhere('is_default', true)?->id ?? '');
            $default = auth()->user()?->default_location_id;

            if ($default && $this->locations->contains('id', $default)) {
                $this->location_id = (string) $default;
            }

            return;
        }

        $p = Purchase::query()
            ->where('client_id', $this->clientId)
            ->whereIn('location_id', $this->allowedLocationIds)
            ->findOrFail($purchase)
            ->load(['items.variant.product', 'items.variant.size', 'items.variant.color']);

        if ($p->status !== 'draft') {
            session()->flash('error', __('Only draft purchases can be edited.'));
            $this->redirectRoute('admin.purchase-orders', navigate: true);

            return;
        }

        $this->purchaseId = $p->id;
        $this->fill($p->only(['supplier_id', 'location_id', 'supplier_invoice_no', 'currency', 'discount_amount', 'tax_amount']));
        $this->exchange_rate = (float) $p->exchange_rate;
        $this->discount_type = $p->discount_type ?: 'fixed';
        $this->discount_value = (float) ($p->discount_value ?: ($this->discount_type === 'fixed' ? $p->discount_amount : 0)) ?: '';
        $this->tax_id = (string) ($p->tax_id ?? '');

        // show the rate this draft was saved with, not today's
        if ($p->usd_to_khr) {
            $this->khrRate = (float) $p->usd_to_khr;
        } elseif ($p->currency !== $this->baseCurrency() && $this->exchange_rate > 0) {
            $this->khrRate = $this->baseCurrency() === 'KHR' ? $this->exchange_rate : round(1 / $this->exchange_rate);
        }

        $this->note = NoteHtml::clean($p->note) ?? '';
        $this->existingInvoiceFile = $p->invoice_file;

        $this->items = $p->items->map(fn($i) => [
            'variant_id' => $i->variant_id,
            ...$this->itemMeta($i->variant),
            'quantity' => $i->quantity,
            'unit_cost' => (float) $i->unit_cost,
            'discount_amount' => (float) $i->discount_amount,
        ])->all();
    }

    /* ---------------- Lookups ---------------- */

    #[Computed]
    public function clientId(): ?int
    {
        return ((int) auth()->user()?->client_id) ?: null;
    }

    #[Computed]
    public function suppliers()
    {
        return Supplier::query()->availableTo($this->clientId)->where('is_active', true)
            ->orderBy('name_en')->get(['id', 'code', 'name_en']);
    }

    #[Computed]
    public function allowedLocationIds(): array
    {
        return Auth::user()->locations->pluck('id')->all();
    }

    #[Computed]
    public function locations()
    {
        return (new Purchase)->location()->getRelated()->newQuery()
            ->whereIn('id', $this->allowedLocationIds)
            ->where('client_id', $this->clientId)
            ->orderBy('name_en')->get();
    }

    /** Active variants of active standard products (not services or combos). */
    private function variantQuery()
    {
        return Variant::query()
            ->where('is_active', true)
            ->whereHas('product', fn($p) => $p
                ->where('client_id', $this->clientId)
                ->where('is_active', true)
                ->where(fn($t) => $t->whereNull('type')->orWhere('type', 0)));
    }

    public function image($model): ?string
    {
        if ($url = $model?->image_url) {
            return Str::startsWith($url, ['http://', 'https://']) ? $url : app(ImageUploadService::class)->url($url);
        }

        return $model?->image_link ?: null;
    }

    #[Computed]
    public function productResults()
    {
        $search = trim($this->productSearch);
        $term = "%{$search}%";
        $like = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        return Product::query()
            ->whereIn('id', $this->variantQuery()->select('product_id'))
            ->when($search !== '', fn($q) => $q->where(fn($w) => $w
                ->where('name_en', $like, $term)
                ->orWhere('name_kh', $like, $term)
                ->orWhereIn('id', $this->variantQuery()
                    ->where(fn($v) => $v->where('sku', $like, $term)->orWhere('barcode', $like, $term))
                    ->select('product_id'))))
            ->orderBy('name_en')
            ->limit(24)
            ->get();
    }

    #[Computed]
    public function pickerProduct(): ?Product
    {
        return $this->pickerId ? Product::where('client_id', $this->clientId)->find($this->pickerId) : null;
    }

    #[Computed]
    public function pickerVariants()
    {
        return $this->pickerId
            ? $this->variantQuery()->with(['product', 'size', 'color'])
            ->where('product_id', $this->pickerId)->orderBy('color_id')->orderBy('size_id')->get()
            : collect();
    }

    /** Stock at the chosen location, so people know how much to order. */
    #[Computed]
    public function pickerStock()
    {
        return Stock::whereIn('variant_id', $this->pickerVariants->pluck('id'))
            ->when($this->location_id, fn($q) => $q->where('location_id', $this->location_id))
            ->get()->groupBy('variant_id')->map(fn($r) => (int) $r->sum('quantity'));
    }

    /* ---------------- Picker ---------------- */

    public function openPicker(string $id): void
    {
        $this->pickerId = $this->variantQuery()->where('product_id', $id)->exists() ? $id : null;
        $added = collect($this->items)->pluck('quantity', 'variant_id');

        $this->pickerQty = $this->pickerVariants->mapWithKeys(fn($v) => [$v->id => $added[$v->id] ?? ''])->all();
    }

    public function closePicker(): void
    {
        $this->pickerId = null;
        $this->pickerQty = [];
    }

    /** Same quantity for every size of one color (0 = no color). */
    public function fillColor(string $colorId, $qty): void
    {
        foreach ($this->pickerVariants as $v) {
            if ((string) ($v->color_id ?? 0) === $colorId) {
                $this->pickerQty[$v->id] = (int) $qty > 0 ? (int) $qty : '';
            }
        }
    }

    public function applyPicker(): void
    {
        foreach ($this->pickerVariants as $v) {
            $this->setQuantity($v, max(0, (int) ($this->pickerQty[$v->id] ?? 0)));
        }

        $this->closePicker();
    }

    /** Enter in the search box: an exact SKU or barcode (scanner) adds one. */
    public function scan(): void
    {
        $code = trim($this->productSearch);

        if ($code === '') {
            return;
        }

        $v = $this->variantQuery()->with(['product', 'size', 'color'])
            ->where(fn($q) => $q->where('sku', $code)->orWhere('barcode', $code))->first();

        if (! $v) {
            $this->toast('warning', __('No product with that code.'));

            return;
        }

        $current = collect($this->items)->firstWhere('variant_id', $v->id)['quantity'] ?? 0;
        $this->setQuantity($v, (int) $current + 1);
        $this->productSearch = '';
    }

    private function setQuantity($variant, int $qty): void
    {
        $index = collect($this->items)->search(fn($i) => $i['variant_id'] === $variant->id);

        if ($qty === 0) {
            if ($index !== false) {
                $this->removeItem($index);
            }
        } elseif ($index !== false) {
            $this->items[$index]['quantity'] = $qty;
        } else {
            $rate = $this->toBase($this->currency, $this->khrRate) ?: 1;

            $this->items[] = [
                ...$this->itemMeta($variant),
                'variant_id' => $variant->id,
                'quantity' => $qty,
                'unit_cost' => round((float) $variant->cost_price / $rate, $this->decimals()),
                'discount_amount' => 0,
            ];
        }
    }

    private function itemMeta($variant): array
    {
        return [
            'product_id' => (string) ($variant?->product_id ?? ''),
            'product_name' => $variant?->product?->name_en ?? '—',
            'option' => collect([$variant?->color?->name_en, $variant?->size?->name_en])->filter()->implode(' / '),
            'sku' => $variant?->sku,
            'color' => (string) $variant?->color?->name_en,
            'size' => (string) $variant?->size?->name_en,
            'has_serial' => (bool) $variant?->product?->has_serial,
            'image' => $this->image($variant) ?: $this->image($variant?->product),
        ];
    }

    /* ---------------- Currency ---------------- */

    public function decimals(): int
    {
        return $this->currency === 'KHR' ? 0 : 2;
    }

    /** Switching currency converts the amounts already typed. */
    public function setCurrency(string $currency): void
    {
        if (! in_array($currency, ['USD', 'KHR']) || $currency === $this->currency) {
            return;
        }

        $old = $this->toBase($this->currency, $this->khrRate);
        $new = $this->toBase($currency, $this->khrRate);

        if ($old <= 0 || $new <= 0) {
            $this->addError('khrRate', __('Enter the exchange rate first.'));

            return;
        }

        $this->currency = $currency;
        $this->exchange_rate = $new;
        $convert = fn($v) => $v === '' || $v === null ? $v : round((float) $v * $old / $new, $this->decimals());

        foreach ($this->items as $k => $item) {
            $this->items[$k]['unit_cost'] = $convert($item['unit_cost']);
            $this->items[$k]['discount_amount'] = $convert($item['discount_amount']);
        }

        $this->tax_amount = $convert($this->tax_amount);

        if ($this->discount_type === 'fixed') {
            $this->discount_value = $convert($this->discount_value);
        }
    }

    public function updatedKhrRate(): void
    {
        $this->exchange_rate = $this->toBase($this->currency, $this->khrRate);
        $this->resetValidation('khrRate');
    }

    public function useSavedRate(): void
    {
        if ($rate = $this->latestRate()) {
            $this->khrRate = (float) $rate->usd_to_khr;
            $this->updatedKhrRate();
        }
    }

    /* ---------------- Items ---------------- */

    public function removeItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
        $this->resetValidation();
    }

    public function removeProduct(string $productId): void
    {
        $this->items = array_values(array_filter($this->items, fn($i) => $i['product_id'] !== $productId));
        $this->resetValidation();
    }

    public function changeQty(int $index, int $delta): void
    {
        if (isset($this->items[$index])) {
            $this->items[$index]['quantity'] = max(1, (int) $this->items[$index]['quantity'] + $delta);
        }
    }

    public function applyCost(string $productId, $cost): void
    {
        if ($cost === null || $cost === '' || (float) $cost < 0) {
            return;
        }

        foreach ($this->items as $k => $item) {
            if ($item['product_id'] === $productId) {
                $this->items[$k]['unit_cost'] = (float) $cost;
            }
        }
    }

    /* ---------------- Tax and discount ---------------- */

    /** The selected tax as a whole number, or null. Stops bad values such as "1.00" reaching PostgreSQL. */
    private function taxId(): ?int
    {
        return filter_var($this->tax_id, FILTER_VALIDATE_INT) ?: null;
    }

    public function updatedTaxId(): void
    {
        $this->tax_id = (string) $this->taxId();
    }

    /** Active taxes of this client, plus shared taxes (no client_id). */
    #[Computed]
    public function taxes()
    {
        $selected = $this->taxId();

        return Tax::query()
            ->where(fn($q) => $q->where('client_id', $this->clientId)->orWhereNull('client_id'))
            ->where(fn($q) => $q->where('is_active', true)->when($selected, fn($w) => $w->orWhere('id', $selected)))
            ->orderBy('name_en')->get();
    }

    public function updatedDiscountType(): void
    {
        $this->discount_value = '';
    }

    /** Real money values of the discount and tax. Tax is a percent, added after the discount. */
    private function amounts(float $subtotal): array
    {
        $value = max(0, (float) $this->discount_value);
        $discount = $this->discount_type === 'percent'
            ? round($subtotal * min(100, $value) / 100, $this->decimals())
            : $value;

        $rate = (float) ($this->taxes->firstWhere('id', $this->taxId())?->rate ?? 0);
        $tax = round(max(0, $subtotal - $discount) * $rate / 100, $this->decimals());

        return [$discount, $tax, $rate];
    }

    public function clearInvoiceFile(): void
    {
        $this->invoiceFile = null;
        $this->existingInvoiceFile = null;
        $this->removeInvoiceFile = true;
    }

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
            $service = app(PurchaseService::class);
            $rate = (float) $this->exchange_rate;
            [, $before] = $service->calculate($lines, 0, 0, $rate);
            [$discount, $tax, $taxRate] = $this->amounts((float) $before['subtotal']);
            [, $totals] = $service->calculate($lines, $discount, $tax, $rate);

            return array_merge($totals, ['discount' => $discount, 'tax' => $tax, 'tax_rate' => $taxRate, 'error' => null]);
        } catch (StockException $e) {
            return ['discount' => 0, 'tax' => 0, 'tax_rate' => 0, 'subtotal' => 0, 'total' => 0, 'total_base' => 0, 'error' => $e->getMessage()];
        }
    }

    /* ---------------- Save ---------------- */

    private function onlyComponentKeys(array $items): array
    {
        return collect($items)
            ->filter(fn($value, $key) => property_exists($this, Str::before((string) $key, '.')))
            ->all();
    }

    public function save(PurchaseService $service, ImageUploadService $uploads): void
    {
        abort_unless($this->clientId, 403);

        $this->exchange_rate = $this->toBase($this->currency, $this->khrRate);

        if ($this->exchange_rate <= 0 || (float) $this->khrRate <= 0) {
            throw ValidationException::withMessages(['khrRate' => __('Enter the exchange rate first.')]);
        }

        $this->note = NoteHtml::clean($this->note) ?? '';

        $this->validate([
            'discount_type' => ['required', 'in:fixed,percent'],
            'discount_value' => ['nullable', 'numeric', 'min:0', ...($this->discount_type === 'percent' ? ['max:100'] : [])],
            'tax_id' => ['nullable', Rule::in($this->taxes->pluck('id')->all())],
        ]);

        // never trust amounts from the browser: work them out again here
        unset($this->totals);
        $totals = $this->totals;

        if ($totals['error']) {
            $this->toast('error', __($totals['error']));

            return;
        }

        $this->discount_amount = $totals['discount'];
        $this->tax_amount = $totals['tax'];
        $taxRate = $totals['tax_rate'];

        $request = PurchaseRequest::create('/', 'POST')->setUserResolver(fn() => auth()->user());

        $rules = array_merge($this->onlyComponentKeys($request->rules()), [
            'currency' => ['required', 'in:USD,KHR'],
            'invoiceFile' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $data = $this->validate($rules, $this->onlyComponentKeys($request->messages()));

        if (! $this->locations->contains('id', $data['location_id'])) {
            throw ValidationException::withMessages(['location_id' => __('You do not have access to this location.')]);
        }

        $uploadedPath = null;
        $oldPathToDelete = null;

        try {
            if ($this->invoiceFile) {
                $uploadedPath = $uploads->upload($this->invoiceFile, 'purchases/invoices');
            }

            DB::transaction(function () use ($service, $data, $taxRate, $uploadedPath, &$oldPathToDelete) {
                $rate = (float) $this->exchange_rate;

                [$lines, $totals] = $service->calculate(
                    $data['items'],
                    (float) ($data['discount_amount'] ?? 0),
                    (float) ($data['tax_amount'] ?? 0),
                    $rate,
                );

                $header = [
                    'location_id' => $data['location_id'],
                    'supplier_id' => $data['supplier_id'],
                    'supplier_invoice_no' => ($data['supplier_invoice_no'] ?? null) ?: null,
                    'currency' => $data['currency'],
                    'exchange_rate' => $rate,
                    'note' => $this->note ?: null, // already sanitised
                    ...$totals,
                ];

                if ($uploadedPath) {
                    $header['invoice_file'] = $uploadedPath;
                } elseif ($this->removeInvoiceFile) {
                    $header['invoice_file'] = null;
                }

                if ($this->purchaseId) {
                    $p = Purchase::query()->where('client_id', $this->clientId)->lockForUpdate()->findOrFail($this->purchaseId);

                    if ($p->status !== 'draft') {
                        throw new StockException('Only draft purchases can be edited.');
                    }

                    if (array_key_exists('invoice_file', $header) && $p->invoice_file && $p->invoice_file !== $header['invoice_file']) {
                        $oldPathToDelete = $p->invoice_file;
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

                $p->forceFill([
                    'usd_to_khr' => (float) $this->khrRate,
                    'exchange_rate_id' => $this->rateId($this->khrRate),
                    'discount_type' => $this->discount_type,
                    'discount_value' => (float) $this->discount_value,
                    'tax_id' => $this->taxId(),
                    'tax_rate' => $this->taxId() ? $taxRate : null,
                ])->save();

                $p->items()->createMany($lines);
            });

            if ($oldPathToDelete) {
                $uploads->delete($oldPathToDelete);
            }
        } catch (\Throwable $e) {
            if ($uploadedPath) {
                $uploads->delete($uploadedPath);
            }

            if ($e instanceof StockException) {
                $this->toast('error', __($e->getMessage()));

                return;
            }

            throw $e;
        }

        session()->flash('status', __('Purchase saved successfully.'));
        $this->redirectRoute('admin.purchase-orders', navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.purchase.purchase-form');
    }
}
