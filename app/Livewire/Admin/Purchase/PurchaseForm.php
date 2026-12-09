<?php

namespace App\Livewire\Admin\Purchase;

use App\Exceptions\StockException;
use App\Http\Requests\Api\V1\PurchaseRequest;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\CodeGenerator;
use App\Services\ImageUploadService;
use App\Services\PurchaseService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Create / edit a purchase on its own page.
 * Flow: choose a product -> choose its variants -> enter quantities.
 */
#[Layout('layouts.app')]
#[Title('Purchase')]
class PurchaseForm extends Component
{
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

    // ---- Product-first picker ----
    public string $productSearch = '';
    public ?string $productId = null;

    /* ---------------------------------------------------------------- */
    /*  Scope                                                            */
    /* ---------------------------------------------------------------- */

    /** Only a client user can create purchases (platform users are view only). */
    #[Computed]
    public function clientId(): ?int
    {
        $id = auth()->user()?->client_id;

        return $id ? (int) $id : null;
    }

    public function mount(?int $purchase = null): void
    {
        abort_unless($this->clientId, 403);

        if (! $purchase) {
            return;
        }

        $p = Purchase::query()->where('client_id', $this->clientId)->findOrFail($purchase)
            ->load('items.variant.product');

        if ($p->status !== 'draft') {
            session()->flash('error', __('Only draft purchases can be edited.'));
            $this->redirectRoute('admin.purchase-orders', navigate: true);

            return;
        }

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
            ...$this->itemMeta($i->variant),
            'quantity' => $i->quantity,
            'unit_cost' => $i->unit_cost,
            'discount_amount' => $i->discount_amount,
        ])->all();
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

    private function variantModel()
    {
        return (new Purchase)->items()->getRelated()->variant()->getRelated();
    }

    /** This client's variants that have stock on hand (adjust the names below if yours differ). */
    private function variantQuery()
    {
        if (! $this->clientId) {
            return null;
        }

        $model = $this->variantModel();
        $table = $model->getTable();
        $hasProduct = method_exists($model, 'product');
        $ownClient = Schema::hasColumn($table, 'client_id');

        // never list variants when we cannot limit them to this client
        if (! $ownClient && ! $hasProduct) {
            return null;
        }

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
            );
    }

    /** Products that still have at least one variant to pick (step 1 of the flow). */
    #[Computed]
    public function productResults()
    {
        $variants = $this->variantQuery();

        if (! $variants || ! method_exists($this->variantModel(), 'product')) {
            return collect();
        }

        $variantModel = $this->variantModel();
        $relation = $variantModel->product();
        $product = $relation->getRelated();
        $term = trim($this->productSearch);
        $like = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        return $product->newQuery()
            ->whereIn($product->getQualifiedKeyName(), $variants->select($variantModel->getTable() . '.' . $relation->getForeignKeyName()))
            ->when($term !== '', fn($q) => $q->where(fn($w) => $w
                ->where('name_en', $like, "%{$term}%")
                ->orWhere('name_kh', $like, "%{$term}%")))
            ->orderBy('name_en')->limit(30)->get();
    }

    /** The product chosen in step 1. */
    #[Computed]
    public function activeProduct()
    {
        return $this->productId
            ? $this->productResults->first(fn($p) => (string) $p->getKey() === (string) $this->productId)
            : null;
    }

    /** Step 2 list: the variants of the chosen product. */
    #[Computed]
    public function variantResults()
    {
        $variants = $this->variantQuery();

        if (! $variants || ! $this->productId || ! $this->activeProduct) {
            return collect();
        }

        $model = $this->variantModel();

        return $variants
            ->where($model->getTable() . '.' . $model->product()->getForeignKeyName(), $this->productId)
            ->orderBy('name_en')->get();
    }

    public function selectProduct(string $id): void
    {
        if ($this->productResults->contains(fn($p) => (string) $p->getKey() === $id)) {
            $this->productId = $id;
            $this->productSearch = '';
            unset($this->activeProduct, $this->variantResults);
        }
    }

    public function clearProduct(): void
    {
        $this->productId = null;
        $this->productSearch = '';
        unset($this->activeProduct, $this->variantResults);
    }

    /** Add every variant of the chosen product that is not in the list yet. */
    public function addAllVariants(): void
    {
        foreach ($this->variantResults as $v) {
            $id = (string) $v->getKey();

            if (! collect($this->items)->contains(fn($i) => (string) $i['variant_id'] === $id)) {
                $this->addItem($id);
            }
        }
    }

    public function productImage($product): ?string
    {
        return $product?->image_url ? app(ImageUploadService::class)->url($product->image_url) : null;
    }

    /** Display fields of one line, so the list can be grouped by product. */
    private function itemMeta($variant): array
    {
        $code = $variant?->sku ?? $variant?->code ?? $variant?->barcode;

        return [
            'product_id' => (string) ($variant?->product?->getKey() ?? ''),
            'product_name' => $variant?->product?->name_en ?? ($variant?->name_en ?? '—'),
            'product_image' => $this->productImage($variant?->product),
            'variant_name' => trim(($variant?->name_en ?? '') . ($code ? ' · ' . $code : ''), ' ·'),
            'label' => $this->variantLabel($variant),
            'image' => $this->variantImage($variant),
        ];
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
                ...$this->itemMeta($variant),
                'variant_id' => $variantId,
                'quantity' => 1,
                'unit_cost' => 0,
                'discount_amount' => 0,
            ];
        }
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

        try {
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
                    $p = Purchase::query()->where('client_id', $this->clientId)
                        ->lockForUpdate()->findOrFail($this->purchaseId);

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
        } catch (StockException $e) {
            $this->dispatch('notify', message: $e->getMessage(), type: 'error');

            return;
        }

        session()->flash('status', __('Purchase saved successfully.'));
        $this->redirectRoute('admin.purchase-orders', navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.purchase.purchase-form');
    }
}
