<?php

namespace App\Livewire\Admin\Inventory;

use App\Models\Purchase;
use App\Models\StockMovement;
use App\Services\ImageUploadService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Stock movement ledger (read only), grouped product -> variant -> movements.
 * Paginated by product, so one product's moves are never split over two pages.
 * Same layout and scoping as the Purchase list. Modal: view
 */
#[Layout('layouts.app')]
#[Title('Stock Movement')]
class StockMovementList extends Component
{
    use WithPagination;

    /**
     * Types that take stock OUT when quantity is stored as a positive number.
     * A negative quantity always counts as out. Adjust to your own type names.
     */
    public const OUT_TYPES = ['out', 'sale', 'transfer_out', 'adjustment_out', 'damage', 'return_out', 'purchase_return'];

    /** movements shown per variant before "Show more" */
    public const PREVIEW = 5;

    // ---- Filters ----
    public string $search = '';
    public string $type = '';
    public string $locationId = '';
    public int $perPage = 10; // products per page
    public ?string $from = '';
    public ?string $to = '';

    // ---- View modal ----
    #[Locked]
    public ?string $movementId = null;

    /* ---------------------------------------------------------------- */
    /*  Models / tables                                                  */
    /* ---------------------------------------------------------------- */

    private function table(): string
    {
        return (new StockMovement)->getTable();
    }

    private function variantModel()
    {
        return (new StockMovement)->variant()->getRelated();
    }

    private function productModel()
    {
        return $this->variantModel()->product()->getRelated();
    }

    private function productKey(): string
    {
        return $this->variantModel()->product()->getForeignKeyName(); // e.g. product_id
    }

    /* ---------------------------------------------------------------- */
    /*  Scope                                                            */
    /* ---------------------------------------------------------------- */

    /** null = platform user (sees every client) */
    #[Computed]
    public function clientId(): ?int
    {
        $id = auth()->user()?->client_id;

        return $id ? (int) $id : null;
    }

    #[Computed]
    public function hasClientColumn(): bool
    {
        return Schema::hasColumn($this->table(), 'client_id');
    }

    private function scoped(): Builder
    {
        if (! $this->clientId) {
            return StockMovement::withoutGlobalScopes();
        }

        return $this->hasClientColumn
            ? StockMovement::query()->where($this->table() . '.client_id', $this->clientId)
            : StockMovement::query()->whereHas('location', fn($l) => $l->where('client_id', $this->clientId));
    }

    /** Scoped movements inside the date range (tabs and tiles) */
    private function dated(): Builder
    {
        $t = $this->table();

        return $this->scoped()
            ->when($this->from, fn($q) => $q->whereDate("$t.created_at", '>=', $this->from))
            ->when($this->to, fn($q) => $q->whereDate("$t.created_at", '<=', $this->to));
    }

    /** dated + tab + location + search: what the list shows */
    private function filtered(): Builder
    {
        $t = $this->table();
        $like = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $term = trim($this->search);
        $columns = $this->variantSearchColumns;

        return $this->dated()
            ->when($this->type !== '', fn($q) => $q->where("$t.type", $this->type))
            ->when($this->locationId !== '', fn($q) => $q->where("$t.location_id", $this->locationId))
            ->when($term !== '', fn($q) => $q->where(fn($w) => $w
                ->where("$t.note", $like, "%{$term}%")
                ->orWhereHas('variant', fn($v) => $v->where(function ($v) use ($columns, $like, $term) {
                    foreach ($columns as $c) {
                        $v->orWhere($v->qualifyColumn($c), $like, "%{$term}%");
                    }
                    $v->orWhereHas('product', fn($p) => $p->where('name_en', $like, "%{$term}%"));
                }))));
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

    public function clearDates(): void
    {
        $this->reset(['from', 'to']);
        $this->resetPage();
    }

    public function updated($property): void
    {
        if (in_array($property, ['search', 'type', 'locationId', 'perPage', 'from', 'to'])) {
            $this->resetPage();
        }
    }

    /* ---------------------------------------------------------------- */
    /*  Lookups / helpers                                                */
    /* ---------------------------------------------------------------- */

    #[Computed]
    public function locations()
    {
        $model = (new StockMovement)->location()->getRelated();

        return $model->newQuery()
            ->when($this->clientId, fn($q) => $q->where('client_id', $this->clientId))
            ->orderBy('name_en')->get();
    }

    /** variant columns that exist, used by the search box */
    #[Computed]
    public function variantSearchColumns(): array
    {
        $table = $this->variantModel()->getTable();

        return array_values(array_filter(
            ['name_en', 'sku', 'code', 'barcode'],
            fn($c) => Schema::hasColumn($table, $c)
        ));
    }

    public function isOut($m): bool
    {
        return (float) $m->quantity < 0 || in_array($m->type, self::OUT_TYPES);
    }

    /** in / out / net quantities of a set of movements */
    public function totals(Collection $moves): array
    {
        $in = $moves->reject(fn($m) => $this->isOut($m))->sum(fn($m) => abs((float) $m->quantity));
        $out = $moves->filter(fn($m) => $this->isOut($m))->sum(fn($m) => abs((float) $m->quantity));

        return ['in' => $in, 'out' => $out, 'net' => $in - $out];
    }

    public function isPurchase($m): bool
    {
        return $m->reference_type && in_array($m->reference_type, [Purchase::class, (new Purchase)->getMorphClass(), 'purchase']);
    }

    public function referenceLabel($m, $purchaseNos): string
    {
        if (! $m->reference_type) {
            return '—';
        }

        if ($this->isPurchase($m) && isset($purchaseNos[$m->reference_id])) {
            return $purchaseNos[$m->reference_id];
        }

        return Str::headline(class_basename($m->reference_type)) . ' #' . $m->reference_id;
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

    /** Variant image URL, falling back to the product image */
    public function variantImage($variant): ?string
    {
        $path = $variant?->image_url ?? $variant?->product?->image_url;

        return $path ? app(ImageUploadService::class)->url($path) : null;
    }

    public function productImage($product): ?string
    {
        return $product?->image_url ? app(ImageUploadService::class)->url($product->image_url) : null;
    }

    private function purchaseNos(Collection $movements)
    {
        $ids = $movements->filter(fn($m) => $this->isPurchase($m))->pluck('reference_id')->unique()->filter();

        return $ids->isEmpty()
            ? collect()
            : Purchase::withoutGlobalScopes()->whereIn('id', $ids)->pluck('purchase_no', 'id');
    }

    #[Computed]
    public function current(): ?StockMovement
    {
        return $this->movementId
            ? $this->scoped()->with(['location', 'variant.product', 'supplier'])->findOrFail($this->movementId)
            : null;
    }

    /* ---------------------------------------------------------------- */
    /*  Grouped list                                                     */
    /* ---------------------------------------------------------------- */

    /** One page of products that have movements, newest activity first */
    private function productPage()
    {
        $t = $this->table();
        $variant = $this->variantModel();
        $product = $this->productModel();
        $vt = $variant->getTable();
        $pt = $product->getTable();
        $vk = $variant->getKeyName();
        $pk = $product->getKeyName();
        $fk = $this->productKey();

        // variants of the outer product row (correlated)
        $variantsOfProduct = $variant->newQueryWithoutScopes()
            ->select("$vt.$vk")
            ->whereColumn("$vt.$fk", "$pt.$pk");

        return $product->newQueryWithoutScopes()
            ->select("$pt.*")
            ->whereIn("$pt.$pk", $variant->newQueryWithoutScopes()
                ->select("$vt.$fk")
                ->whereIn("$vt.$vk", $this->filtered()->select("$t.variant_id")))
            ->selectSub(
                $this->filtered()->selectRaw("max($t.id)")->whereIn("$t.variant_id", $variantsOfProduct),
                'last_move_id'
            )
            ->orderByDesc('last_move_id')
            ->paginate($this->perPage);
    }

    /** product -> variants -> movements for the products of this page */
    private function groups($products): array
    {
        $t = $this->table();
        $variant = $this->variantModel();
        $fk = $this->productKey();
        $ids = $products->getCollection()->modelKeys();

        $movements = empty($ids) ? collect() : $this->filtered()
            ->with(['location', 'variant.product', 'supplier'])
            ->whereIn("$t.variant_id", $variant->newQueryWithoutScopes()
                ->select($variant->getKeyName())->whereIn($fk, $ids))
            ->orderByDesc("$t.id")
            ->get();

        $groups = $products->getCollection()->map(function ($product) use ($movements, $fk) {
            $rows = $movements->filter(fn($m) => (string) $m->variant?->{$fk} === (string) $product->getKey())->values();

            $variants = $rows->groupBy('variant_id')->map(fn($moves) => [
                'variant' => $moves->first()->variant,
                'moves' => $moves->values(),
                'last' => $moves->first(), // newest
                ...$this->totals($moves),
            ])->values();

            return [
                'product' => $product,
                'variants' => $variants,
                'moves' => $rows->count(),
                ...$this->totals($rows),
            ];
        });

        return [$groups, $movements];
    }

    /* ---------------------------------------------------------------- */
    /*  Actions                                                          */
    /* ---------------------------------------------------------------- */

    public function view(string $id): void
    {
        $this->closeModal();
        $this->movementId = (string) $this->scoped()->findOrFail($id)->getKey();
    }

    public function closeModal(): void
    {
        $this->reset('movementId');
        unset($this->current);
    }

    public function render()
    {
        $products = $this->productPage();
        [$groups, $movements] = $this->groups($products);

        $counts = $this->dated()->selectRaw('type, count(*) as total')
            ->groupBy('type')->orderBy('type')->pluck('total', 'type');

        $inQty = (float) $this->dated()
            ->where('quantity', '>', 0)->whereNotIn('type', self::OUT_TYPES)
            ->sum('quantity');

        $outQty = (float) $this->dated()
            ->where(fn($w) => $w->where('quantity', '<', 0)->orWhereIn('type', self::OUT_TYPES))
            ->sum(DB::raw('ABS(quantity)'));

        $current = $this->current;

        return view('livewire.admin.inventory.stock-movement-list', [
            'products' => $products,
            'groups' => $groups,
            'counts' => $counts,
            'inQty' => $inQty,
            'outQty' => $outQty,
            'purchaseNos' => $this->purchaseNos($movements->concat($current ? [$current] : [])),
        ]);
    }
}
