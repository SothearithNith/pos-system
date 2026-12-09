<?php

namespace App\Livewire\Inventory;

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

    // ---- Low stock level ----
    public $min_quantity = 0;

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

    private function scoped()
    {
        if (! $this->clientId) {
            return Stock::withoutGlobalScopes();
        }

        $query = Stock::query();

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
            ->orderBy('name_en')->get();
    }

    #[Computed]
    public function suppliers()
    {
        return Supplier::query()->availableTo($this->clientId)
            ->where('is_active', true)->orderBy('name_en')->get(['id', 'code', 'name_en']);
    }

    #[Computed]
    public function variantResults()
    {
        if (! $this->clientId || $this->modal !== 'opening') {
            return collect();
        }

        // opening stock is per location, so a location must be chosen first
        if ($this->location_id === '' || $this->location_id === null) {
            return collect();
        }

        $term = trim($this->variantSearch);
        $like = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $model = (new Stock)->variant()->getRelated();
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
            )
            ->when($term !== '', fn($q) => $q->where(fn($w) => $w
                ->where('sku', $like, "%{$term}%")
                ->orWhere('barcode', $like, "%{$term}%")
                ->orWhere('name_en', $like, "%{$term}%")
                ->orWhere('name_kh', $like, "%{$term}%")
                ->orWhereHas('product', fn($p) => $p->where('name_en', $like, "%{$term}%"))))
            ->limit(30)->get();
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

    public function saveMin(): void
    {
        $s = $this->findOwn($this->stockId);
        $data = $this->validate(['min_quantity' => ['required', 'integer', 'min:0']]);

        $s->update($data);
        $this->closeModal();
        $this->toast(__('Low stock level updated.'));
    }

    public function closeModal(): void
    {
        $this->reset(['modal', 'stockId', 'location_id', 'supplier_id', 'items', 'variantSearch', 'min_quantity']);
        $this->resetValidation();
        unset($this->current);
    }

    private function toast(string $message, string $type = 'success'): void
    {
        $this->dispatch('notify', message: $message, type: $type);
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

        return view('livewire.inventory.stock-list', ['stocks' => $stocks, 'stats' => $stats]);
    }
}
