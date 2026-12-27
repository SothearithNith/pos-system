<?php

namespace App\Livewire\Admin\Purchase;

use App\Exceptions\StockException;
use App\Http\Requests\Api\V1\PurchaseRequest;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\CodeGenerator;
use App\Services\ImageUploadService;
use App\Services\PurchaseService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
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
    use WithFileUploads;

    #[Locked]
    public ?int $purchaseId = null;

    // ---- Purchase form ----
    public $supplier_id = '';
    public $location_id = '';
    public $supplier_invoice_no = '';
    public $currency = 'USD';
    public $exchange_rate = 1;
    public $discount_amount = '';
    public $tax_amount = '';
    public string $note = '';
    public array $items = [];

    // ---- Invoice file upload ----
    public $invoiceFile = null;
    public ?string $existingInvoiceFile = null;
    public bool $removeInvoiceFile = false;

    // ---- Product-first picker ----
    public string $productSearch = '';
    public string $variantSearch = '';
    public ?string $productId = null;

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
            $defaultLoc = auth()->user()?->default_location_id;
            if ($defaultLoc && $this->locations->contains('id', $defaultLoc)) {
                $this->location_id = (string) $defaultLoc;
            }

            return;
        }

        $p = Purchase::query()
            ->where('client_id', $this->clientId)
            ->whereIn('location_id', $this->allowedLocationIds)
            ->findOrFail($purchase)
            ->load(['items.variant.product', 'items.variant.size:id,name_en', 'items.variant.color:id,name_en,code']);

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
        ]));
        $this->note = (string) $p->note;
        $this->existingInvoiceFile = $p->invoice_file;

        $this->items = $p->items->map(fn($i) => [
            'variant_id' => $i->variant_id,
            ...$this->itemMeta($i->variant),
            'quantity' => $i->quantity,
            'unit_cost' => $i->unit_cost,
            'discount_amount' => $i->discount_amount,
        ])->all();
    }

    /* ---------------------------------------------------------------- */
    /*  Lookups & Images                                                 */
    /* ---------------------------------------------------------------- */

    #[Computed]
    public function suppliers()
    {
        return Supplier::query()
            ->availableTo($this->clientId)
            ->where('is_active', true)
            ->orderBy('name_en')
            ->get(['id', 'code', 'name_en']);
    }

    #[Computed]
    public function allowedLocationIds(): array
    {
        return Auth::user()->locations->pluck('id')->toArray();
    }

    #[Computed]
    public function locations()
    {
        return (new Purchase)->location()->getRelated()->newQuery()
            ->whereIn('id', $this->allowedLocationIds)
            ->where('client_id', $this->clientId)
            ->orderBy('name_en')
            ->get();
    }

    private function variantModel()
    {
        return (new Purchase)->items()->getRelated()->variant()->getRelated();
    }

    private function resolveImage(?string $filePath, ?string $externalLink = null): ?string
    {
        if ($filePath) {
            return Str::startsWith($filePath, ['http://', 'https://'])
                ? $filePath
                : app(ImageUploadService::class)->url($filePath);
        }

        return $externalLink ?: null;
    }

    public function productImage($product): ?string
    {
        return $this->resolveImage($product?->image_url, $product?->image_link);
    }

    public function variantImage($variant): ?string
    {
        return $this->resolveImage($variant?->image_url, $variant?->image_link)
            ?: $this->productImage($variant?->product);
    }

    /** All active standard product variants for this client. */
    private function variantQuery()
    {
        if (! $this->clientId) {
            return null;
        }

        $model = $this->variantModel();
        $table = $model->getTable();
        $ownClient = Schema::hasColumn($table, 'client_id');

        return $model->newQuery()
            ->with(['product', 'size:id,name_en', 'color:id,name_en,code'])
            ->where('is_active', true)
            ->whereHas('product', fn($p) => $p
                ->where('client_id', $this->clientId)
                ->where('is_active', true)
                ->where(fn($t) => $t->whereNull('type')->orWhere('type', 0)))
            ->when($ownClient, fn($q) => $q->where('client_id', $this->clientId));
    }

    #[Computed]
    public function productResults()
    {
        $variants = $this->variantQuery();
        if (! $variants) {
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
            ->orderBy('name_en')
            ->limit(30)
            ->get();
    }

    #[Computed]
    public function activeProduct()
    {
        return $this->productId
            ? $this->productResults->first(fn($p) => (string) $p->getKey() === (string) $this->productId)
            : null;
    }

    #[Computed]
    public function variantResults()
    {
        $variants = $this->variantQuery();
        if (! $variants || ! $this->productId || ! $this->activeProduct) {
            return collect();
        }

        $model = $this->variantModel();
        $term = trim($this->variantSearch);
        $like = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        return $variants
            ->where($model->getTable() . '.' . $model->product()->getForeignKeyName(), $this->productId)
            ->when($term !== '', fn($q) => $q->where(fn($w) => $w
                ->where('name_en', $like, "%{$term}%")
                ->orWhere('sku', $like, "%{$term}%")
                ->orWhere('barcode', $like, "%{$term}%")))
            ->orderBy('name_en')
            ->get();
    }

    public function selectProduct(string $id): void
    {
        if ($this->productResults->contains(fn($p) => (string) $p->getKey() === $id)) {
            $this->productId = $id;
            $this->productSearch = '';
            $this->variantSearch = '';
            unset($this->activeProduct, $this->variantResults);
        }
    }

    public function clearProduct(): void
    {
        $this->productId = null;
        $this->productSearch = '';
        $this->variantSearch = '';
        unset($this->activeProduct, $this->variantResults);
    }

    public function addAllVariants(): void
    {
        foreach ($this->variantResults as $v) {
            $id = (string) $v->getKey();
            if (! collect($this->items)->contains(fn($i) => (string) $i['variant_id'] === $id)) {
                $this->addItem($id);
            }
        }
    }

    public function clearInvoiceFile(): void
    {
        $this->invoiceFile = null;
        $this->existingInvoiceFile = null;
        $this->removeInvoiceFile = true;
    }

    private function itemMeta($variant): array
    {
        $code = $variant?->sku ?? $variant?->code ?? $variant?->barcode;

        return [
            'product_id' => (string) ($variant?->product?->getKey() ?? ''),
            'product_name' => $variant?->product?->name_en ?? ($variant?->name_en ?? '—'),
            'product_image' => $this->productImage($variant?->product),
            'variant_name' => trim(($variant?->name_en ?? '') . ($code ? ' · ' . $code : ''), ' ·'),
            'size' => $variant?->size?->name_en,
            'color' => $variant?->color?->name_en,
            'label' => $this->variantLabel($variant),
            'image' => $this->variantImage($variant),
        ];
    }

    public function variantLabel($variant): string
    {
        if (! $variant) {
            return '—';
        }

        $name = array_filter([$variant->product?->name_en, $variant->name_en ?? $variant->name]);
        $code = $variant->sku ?? $variant->code ?? $variant->barcode;

        return trim(implode(' - ', $name) . ($code ? " ({$code})" : '')) ?: (string) $variant->getKey();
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
                'unit_cost' => (float) ($variant->cost_price ?? 0),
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

    public function changeQty(int $index, int $delta): void
    {
        if (! isset($this->items[$index])) {
            return;
        }

        $this->items[$index]['quantity'] = max(1, (int) $this->items[$index]['quantity'] + $delta);
    }

    public function applyBulkToProduct(string $productId, $qty = null, $cost = null): void
    {
        $hasQty = $qty !== null && $qty !== '' && (int) $qty >= 1;
        $hasCost = $cost !== null && $cost !== '' && (float) $cost >= 0;

        if (! $hasQty && ! $hasCost) {
            return;
        }

        foreach ($this->items as $k => $item) {
            if ((string) ($item['product_id'] ?? '') !== $productId) {
                continue;
            }
            if ($hasQty) {
                $this->items[$k]['quantity'] = (int) $qty;
            }
            if ($hasCost) {
                $this->items[$k]['unit_cost'] = (float) $cost;
            }
        }
    }

    private function onlyComponentKeys(array $items): array
    {
        return collect($items)
            ->filter(fn($value, $key) => property_exists($this, Str::before((string) $key, '.')))
            ->all();
    }

    public function save(PurchaseService $service, ImageUploadService $uploads): void
    {
        abort_unless($this->clientId, 403);

        $request = PurchaseRequest::create('/', 'POST')->setUserResolver(fn() => auth()->user());

        // Drop API-only rules (e.g. invoice_file) and add the Livewire upload rule.
        $rules = $this->onlyComponentKeys($request->rules()) + [
            'invoiceFile' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ];
        $messages = $this->onlyComponentKeys($request->messages());

        $data = $this->validate($rules, $messages);
        if (! $this->locations->contains('id', $data['location_id'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'location_id' => __('You do not have access to this location.'),
            ]);
        }
        $cleanNote = trim(strip_tags((string) ($data['note'] ?? ''), '<b><strong><i><em><u><ul><ol><li><br><p>'));
        $cleanNote = trim(strip_tags($cleanNote)) === '' ? null : $cleanNote;

        $uploadedPath = null;
        $oldPathToDelete = null;

        try {
            if ($this->invoiceFile) {
                $uploadedPath = $uploads->upload($this->invoiceFile, 'purchases/invoices');
            }

            DB::transaction(function () use ($service, $data, $cleanNote, $uploadedPath, &$oldPathToDelete) {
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
                    'note' => $cleanNote,
                    ...$totals,
                ];

                if ($uploadedPath) {
                    $header['invoice_file'] = $uploadedPath;
                } elseif ($this->removeInvoiceFile) {
                    $header['invoice_file'] = null;
                }

                if ($this->purchaseId) {
                    $p = Purchase::query()
                        ->where('client_id', $this->clientId)
                        ->lockForUpdate()
                        ->findOrFail($this->purchaseId);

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

                $p->items()->createMany($lines);
            });

            if ($oldPathToDelete) {
                $uploads->delete($oldPathToDelete);
            }
        } catch (StockException $e) {
            if ($uploadedPath) {
                $uploads->delete($uploadedPath);
            }
            $this->dispatch('notify', message: $e->getMessage(), type: 'error');

            return;
        } catch (\Throwable $e) {
            if ($uploadedPath) {
                $uploads->delete($uploadedPath);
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
