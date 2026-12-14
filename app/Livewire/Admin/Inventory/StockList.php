<?php

namespace App\Livewire\Admin\Inventory;

use App\Exceptions\StockException;
use App\Http\Requests\Api\V1\StockOpeningRequest;
use App\Models\Stock;
use App\Models\Supplier;
use App\Services\ImageUploadService;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Stock')]
class StockList extends Component
{
    use WithPagination;

    // ---- Filters ----
    public string $search = '';
    public string $locationFilter = '';
    public string $level = '';          // '' | low | out
    public int $perPage = 10;

    // ---- Modals: opening | min ----
    #[Locked]
    public ?string $modal = null;
    #[Locked]
    public ?int $stockId = null;

    // ---- Opening form ----
    public $location_id = '';
    public $supplier_id = '';
    public array $items = [];
    public string $variantSearch = '';
    public string $productSearch = '';
    public ?string $productId = null;

    // ---- Low stock level ----
    public $min_quantity = 0;
    public bool $min_apply_all = false; // every variant of the product
    public bool $min_all_locations = false;

    /* ---------------------------------------------------------------- */
    /*  Scope                                                            */
    /* ---------------------------------------------------------------- */

    /** null = master admin (sees every client, view only) */
    #[Computed]
    public function clientId(): ?int
    {
        $id = auth()->user()?->client_id;

        return $id ? (int) $id : null;
    }

    /** The user's default and extra locations. Empty = not limited. */
    #[Computed]
    public function userLocationIds(): array
    {
        return auth()->user()?->allowedLocationIds() ?? [];
    }

    private function canUseLocation($id): bool
    {
        return $this->locations->contains(fn($l) => (string) $l->getKey() === (string) $id);
    }

    private function scoped()
    {
        if (! $this->clientId) {
            return Stock::withoutGlobalScopes();
        }

        $query = Stock::query();

        $query->when($this->userLocationIds, fn($q, $ids) => $q->whereIn('location_id', $ids));

        // stock rows are limited through their location when they have no client column
        return Schema::hasColumn((new Stock)->getTable(), 'client_id')
            ? $query->where('client_id', $this->clientId)
            : $query->whereHas('location', fn($l) => $l->where('client_id', $this->clientId));
    }

    private function findOwn(int $id): Stock
    {
        abort_unless($this->clientId, 403);

        return $this->scoped()->findOrFail($id);
    }

    /* ---------------------------------------------------------------- */
    /*  Lookups                                                          */
    /* ---------------------------------------------------------------- */

    #[Computed]
    public function locations()
    {
        return (new Stock)->location()->getRelated()->newQuery()
            ->when($this->clientId, fn($q) => $q->where('client_id', $this->clientId))
            ->when($this->userLocationIds, fn($q, $ids) => $q->whereKey($ids))
            ->orderBy('name_en')->get();
    }

    #[Computed]
    public function suppliers()
    {
        return Supplier::query()->availableTo($this->clientId)
            ->where('is_active', true)->orderBy('name_en')->get(['id', 'code', 'name_en']);
    }

    private function variantModel()
    {
        return (new Stock)->variant()->getRelated();
    }

    /** Variants of this client with no stock row yet at the chosen location. */
    private function variantQuery()
    {
        if (! $this->clientId || $this->modal !== 'opening') {
            return null;
        }

        // opening stock is per location, so a location must be chosen first
        if (! $this->canUseLocation($this->location_id)) {
            return null;
        }

        $model = $this->variantModel();
        $ownClient = Schema::hasColumn($model->getTable(), 'client_id');

        // variants that already have a stock row (opening stock) at this location
        $taken = Stock::withoutGlobalScopes()
            ->where('location_id', $this->location_id)
            ->pluck('variant_id');

        return $model->newQuery()->with('product')
            ->whereNotIn($model->getQualifiedKeyName(), $taken)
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

        $name = implode(' - ', array_filter([$variant->product?->name_en, $variant->name_en]));

        return trim($name . ($variant->sku ? " ({$variant->sku})" : '')) ?: (string) $variant->getKey();
    }

    /** Variant image URL, falling back to the product image; null when neither has one. */
    public function variantImage($variant): ?string
    {
        $path = $variant?->image_url ?: $variant?->product?->image_url;

        return $path ? app(ImageUploadService::class)->url($path) : null;
    }

    #[Computed]
    public function current(): ?Stock
    {
        return $this->stockId
            ? $this->scoped()->with(['location', 'variant.product'])->findOrFail($this->stockId)
            : null;
    }

    /* ---------------------------------------------------------------- */
    /*  Actions                                                          */
    /* ---------------------------------------------------------------- */

    public function updated($property): void
    {
        if (in_array($property, ['search', 'locationFilter', 'level', 'perPage'])) {
            $this->resetPage();
        }
    }

    /** Changing the location drops added variants that already have stock there. */
    public function updatedLocationId(): void
    {
        if (! $this->location_id || ! $this->items) {
            return;
        }

        $taken = Stock::withoutGlobalScopes()
            ->where('location_id', $this->location_id)
            ->whereIn('variant_id', array_column($this->items, 'variant_id'))
            ->pluck('variant_id')
            ->map(fn($id) => (string) $id)
            ->all();

        $this->items = array_values(array_filter(
            $this->items,
            fn($i) => ! in_array((string) $i['variant_id'], $taken, true)
        ));
    }

    public function openOpening(): void
    {
        abort_unless($this->clientId, 403);

        $this->closeModal();
        $this->modal = 'opening';

        // preselect the user's default location
        $default = auth()->user()->default_location_id;
        $this->location_id = $this->canUseLocation($default) ? (string) $default : '';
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
                'unit_cost' => '',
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

    public function saveOpening(StockService $service): void
    {
        abort_unless($this->clientId, 403);

        $request = StockOpeningRequest::create('/', 'POST')->setUserResolver(fn() => auth()->user());
        $data = $this->validate($request->rules(), $request->messages());

        // the browser can send any id, so check it again here
        abort_unless($this->canUseLocation($data['location_id']), 403);

        $items = array_map(fn($i) => array_filter([
            'variant_id' => $i['variant_id'],
            'quantity' => (int) $i['quantity'],
            'unit_cost' => $i['unit_cost'] === '' || $i['unit_cost'] === null ? null : (float) $i['unit_cost'],
            'supplier_id' => $data['supplier_id'] ?: null,
        ], fn($v) => $v !== null), $data['items']);

        try {
            $service->opening($this->clientId, $data['location_id'], $items, auth()->id());
        } catch (StockException $e) {
            $this->toast($e->getMessage(), 'error');

            return;
        }

        $this->closeModal();
        $this->toast(__('Opening stock saved successfully.'));
    }

    public function openMin(int $id): void
    {
        $s = $this->findOwn($id);

        $this->closeModal();
        $this->stockId = $s->id;
        $this->min_quantity = $s->min_quantity;
        $this->modal = 'min';
    }

    /** From the product row: opens with "all variants" already ticked. */
    public function openProductMin(int $id): void
    {
        $this->openMin($id);
        $this->min_apply_all = true;
        $this->min_all_locations = $this->locationFilter === '';
    }

    public function saveMin(): void
    {
        $s = $this->findOwn($this->stockId);
        $data = $this->validate(['min_quantity' => ['required', 'integer', 'min:0']]);
        $productId = $s->variant?->product_id;

        if ($this->min_apply_all && $productId) {
            // scoped() keeps this inside the user's client and locations
            $count = $this->scoped()
                ->when(! $this->min_all_locations, fn($q) => $q->where('location_id', $s->location_id))
                ->whereHas('variant', fn($v) => $v->where('product_id', $productId))
                ->update(['min_quantity' => (int) $data['min_quantity']]);
        } else {
            $s->update($data);
            $count = 1;
        }

        $this->closeModal();
        $this->toast(trans_choice('{1} Low stock level updated.|[2,*] Low stock level updated for :count variants.', $count));
    }

    public function closeModal(): void
    {
        $this->reset(['modal', 'stockId', 'location_id', 'supplier_id', 'items', 'variantSearch', 'productSearch', 'productId', 'min_quantity', 'min_apply_all', 'min_all_locations']);
        $this->resetValidation();
        unset($this->current);
    }

    private function toast(string $message, string $type = 'success'): void
    {
        $this->dispatch('notify', message: $message, type: $type);
    }

    /* ---------------------------------------------------------------- */
    /*  Sorting: keep the variants of one product together                */
    /* ---------------------------------------------------------------- */

    /** product id of the stock row's variant (correlated sub query) */
    private function productKeySort()
    {
        $stock = new Stock;
        $variant = $stock->variant();
        $model = $variant->getRelated();
        $table = $model->getTable();

        return $model->newQuery()
            ->select($table . '.' . $model->product()->getForeignKeyName())
            ->whereColumn($table . '.' . $model->getKeyName(), $stock->getTable() . '.' . $variant->getForeignKeyName())
            ->limit(1);
    }

    private function productNameSort()
    {
        $product = $this->variantModel()->product()->getRelated();

        return $product->newQuery()->select('name_en')
            ->whereIn($product->getQualifiedKeyName(), $this->productKeySort())
            ->limit(1);
    }

    private function variantNameSort()
    {
        $stock = new Stock;
        $variant = $stock->variant();
        $model = $variant->getRelated();
        $table = $model->getTable();

        return $model->newQuery()->select($table . '.name_en')
            ->whereColumn($table . '.' . $model->getKeyName(), $stock->getTable() . '.' . $variant->getForeignKeyName())
            ->limit(1);
    }

    public function render()
    {
        $like = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        $stocks = $this->scoped()
            ->with(['location', 'variant.product'])
            ->when($this->locationFilter !== '', fn($q) => $q->where('location_id', $this->locationFilter))
            ->when($this->level === 'low', fn($q) => $q->whereColumn('quantity', '<=', 'min_quantity')->where('quantity', '>', 0))
            ->when($this->level === 'out', fn($q) => $q->where('quantity', '<=', 0))
            ->when($this->search !== '', fn($q) => $q->whereHas('variant', fn($v) => $v->where(fn($w) => $w
                ->where('sku', $like, "%{$this->search}%")
                ->orWhere('barcode', $like, "%{$this->search}%")
                ->orWhere('name_en', $like, "%{$this->search}%")
                ->orWhere('name_kh', $like, "%{$this->search}%")
                ->orWhereHas('product', fn($p) => $p->where('name_en', $like, "%{$this->search}%")))))
            ->orderBy($this->productNameSort())
            ->orderBy($this->productKeySort())
            ->orderBy($this->variantNameSort())
            ->latest('updated_at')
            ->paginate($this->perPage);

        $base = $this->scoped()->when($this->locationFilter !== '', fn($q) => $q->where('location_id', $this->locationFilter));

        $stats = [
            'items' => (clone $base)->count(),
            'units' => (int) (clone $base)->sum('quantity'),
            'low' => (clone $base)->whereColumn('quantity', '<=', 'min_quantity')->where('quantity', '>', 0)->count(),
            'out' => (clone $base)->where('quantity', '<=', 0)->count(),
            'value' => (float) (clone $base)->sum(DB::raw('quantity * avg_cost')),
        ];

        return view('livewire.admin.inventory.stock-list', [
            'stocks' => $stocks,
            'groups' => $stocks->getCollection()->groupBy(fn($s) => (string) ($s->variant?->product_id ?? '')),
            'stats' => $stats,
        ]);
    }
}
