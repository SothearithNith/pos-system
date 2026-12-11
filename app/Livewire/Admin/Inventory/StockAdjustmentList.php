<?php

// app/Livewire/Admin/Inventory/StockAdjustmentList.php

namespace App\Livewire\Admin\Inventory;

use App\Exceptions\StockException;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockAdjustment;
use App\Models\StockLocation;
use App\Models\Variant;
use App\Services\CodeGenerator;
use App\Services\ImageUploadService;
use App\Services\StockService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Stock Adjustments')]
class StockAdjustmentList extends Component
{
    use WithPagination;

    public const PER_PAGE = [10, 15, 25, 50];
    public const PERIODS = ['all', 'day', 'week', 'month', 'custom'];

    /** permission needed to approve (change it to the one you use) */
    private const APPROVE_PERMISSION = 'stock-adjustments.approve';

    /** columns that may hold the stored image path, first filled one wins */
    private const IMAGE_COLUMNS = ['image', 'image_url'];

    private const VARIANT_WITH = ['product', 'color', 'size'];

    /** how many products the picker lists at once */
    private const PICKER_LIMIT = 20;

    /* ---------- filters (kept in the URL) ---------- */
    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(as: 'location', except: '')]
    public string $locationId = '';

    #[Url(except: '')]
    public string $reason = '';

    /** all | day | week | month | custom  (default: day = today) */
    #[Url(except: 'day')]
    public string $period = 'day';

    /** reference date (Y-m-d) for day / week / month; empty = today */
    #[Url(except: '')]
    public string $anchor = '';

    /** custom range (Y-m-d), either side may be empty */
    #[Url(as: 'from', except: '')]
    public string $dateFrom = '';

    #[Url(as: 'to', except: '')]
    public string $dateTo = '';

    #[Url(except: 15)]
    public int $perPage = 15;

    /* ---------- create / edit modal ---------- */
    public bool $showForm = false;
    public ?string $editingId = null;
    public $formLocationId = '';
    public string $formReason = '';
    public string $formNote = '';

    /* ---------- product → variant picker ---------- */

    /** step 1: search products (name, khmer name, or any variant SKU / barcode) */
    public string $productSearch = '';

    /** step 2: the chosen product whose variants are listed */
    public ?string $activeProductId = null;

    /** step 2: filter the variants (SKU, barcode, color, size) */
    public string $variantSearch = '';

    /**
     * Lines of the form, keyed by variant_id:
     * ['variant_id','product_id','sku','name','meta','color_code','image','system','qty','cost','note']
     */
    public array $items = [];

    /* ---------- detail modal ---------- */
    public ?string $viewId = null;

    /* ---------- confirm modal ---------- */
    public ?string $confirmAction = null; // approve | cancel | delete
    public $confirmId = null;

    public function updated(string $property): void
    {
        if ($property === 'perPage' && ! in_array($this->perPage, self::PER_PAGE, true)) {
            $this->perPage = 15;
        }

        if ($property === 'period' && ! in_array($this->period, self::PERIODS, true)) {
            $this->period = 'day';
        }

        if (in_array($property, ['search', 'status', 'locationId', 'reason', 'period', 'anchor', 'dateFrom', 'dateTo', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    /** back to the defaults (today, no other filter) */
    public function clearFilters(): void
    {
        $this->reset('search', 'status', 'locationId', 'reason', 'period', 'anchor', 'dateFrom', 'dateTo');
        $this->resetPage();
    }

    /* ---------------------------------------------------------------
     |  Date filter
     | --------------------------------------------------------------- */

    public function setPeriod(string $period): void
    {
        $this->period = in_array($period, self::PERIODS, true) ? $period : 'day';
        $this->anchor = '';

        if ($this->period !== 'custom') {
            $this->reset('dateFrom', 'dateTo');
        }

        $this->resetPage();
    }

    /** previous (-1) / next (+1) day, week or month */
    public function shift(int $direction): void
    {
        $step = $direction < 0 ? -1 : 1;
        $date = $this->anchorDate();

        $date = match ($this->period) {
            'day'   => $date->addDays($step),
            'week'  => $date->addWeeks($step),
            'month' => $date->addMonthsNoOverflow($step),
            default => null,
        };

        if ($date) {
            $this->anchor = $date->isToday() ? '' : $date->toDateString();
            $this->resetPage();
        }
    }

    public function goToCurrent(): void
    {
        $this->anchor = '';
        $this->resetPage();
    }

    private function parseDate(string $value): ?CarbonImmutable
    {
        if ($value === '') {
            return null;
        }

        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }

        return $date ?: null;
    }

    private function anchorDate(): CarbonImmutable
    {
        return $this->parseDate($this->anchor) ?? CarbonImmutable::today();
    }

    /** value of the "jump to date" input (always a real date, today by default) */
    #[Computed]
    public function anchorValue(): string
    {
        return $this->anchorDate()->toDateString();
    }

    /** [from, to] of the selected period, or null for "all time" */
    #[Computed]
    public function range(): ?array
    {
        $d = $this->anchorDate();

        return match ($this->period) {
            'day'    => [$d->startOfDay(), $d->endOfDay()],
            'week'   => [$d->startOfWeek(), $d->endOfWeek()],
            'month'  => [$d->startOfMonth(), $d->endOfMonth()],
            'custom' => $this->customRange(),
            default  => null,
        };
    }

    private function customRange(): ?array
    {
        $from = $this->parseDate($this->dateFrom)?->startOfDay();
        $to = $this->parseDate($this->dateTo)?->endOfDay();

        if (! $from && ! $to) {
            return null;
        }

        // reversed dates: swap instead of showing nothing
        if ($from && $to && $from->greaterThan($to)) {
            [$from, $to] = [$to->startOfDay(), $from->endOfDay()];
        }

        return [$from, $to];
    }

    #[Computed]
    public function periodLabel(): string
    {
        $range = $this->range;

        if (! $range) {
            return __('All time');
        }

        [$from, $to] = $range;

        return match ($this->period) {
            'day'    => $from->translatedFormat('D, d M Y'),
            'month'  => $from->translatedFormat('F Y'),
            'week'   => $from->translatedFormat('d M') . ' – ' . $to->translatedFormat('d M Y'),
            default  => match (true) {
                $from && $to => $from->translatedFormat('d M Y') . ' – ' . $to->translatedFormat('d M Y'),
                (bool) $from => __('From') . ' ' . $from->translatedFormat('d M Y'),
                default      => __('Until') . ' ' . $to->translatedFormat('d M Y'),
            },
        };
    }

    /** true when the selected day / week / month contains today */
    #[Computed]
    public function isCurrentPeriod(): bool
    {
        $range = $this->range;

        return $range && $range[0] && $range[1] && today()->between($range[0], $range[1]);
    }

    /* ---------------------------------------------------------------
     |  Static data
     | --------------------------------------------------------------- */

    /** reason => [label, icon, tone] */
    #[Computed]
    public function reasons(): array
    {
        return [
            'damaged'     => [__('Damaged'), 'bi-heartbreak', 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300'],
            'expired'     => [__('Expired'), 'bi-hourglass-bottom', 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300'],
            'lost'        => [__('Lost'), 'bi-question-circle', 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300'],
            'found'       => [__('Found'), 'bi-search-heart', 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300'],
            'other'       => [__('Other'), 'bi-three-dots', 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300'],
            'stock_count' => [__('Stock count'), 'bi-clipboard-check', 'bg-sky-50 text-sky-600 dark:bg-sky-500/15 dark:text-sky-300'],
        ];
    }

    /** reasons staff may choose manually (stock_count comes from stock checks) */
    private function manualReasons(): array
    {
        return ['damaged', 'expired', 'lost', 'found', 'other'];
    }

    #[Computed]
    public function canApprove(): bool
    {
        return (bool) auth()->user()?->can(self::APPROVE_PERMISSION);
    }

    /* ---------------------------------------------------------------
     |  List data
     | --------------------------------------------------------------- */

    #[Computed]
    public function locations()
    {
        return StockLocation::query()->orderBy('name_en')->get(['id', 'name_en', 'name_kh', 'code']);
    }

    /** location + reason + date filters shared by the list and the status counts */
    private function scoped($query)
    {
        return $query
            ->when($this->locationId !== '', fn($q) => $q->where('location_id', $this->locationId))
            ->when($this->reason !== '', fn($q) => $q->where('reason', $this->reason))
            ->when($this->range, function ($q, $range) {
                // same date the list shows: approved > created
                [$from, $to] = $range;
                $date = 'COALESCE(approved_at, created_at)';

                if ($from) {
                    $q->whereRaw("{$date} >= ?", [$from->toDateTimeString()]);
                }
                if ($to) {
                    $q->whereRaw("{$date} <= ?", [$to->toDateTimeString()]);
                }
            });
    }

    #[Computed]
    public function statusCounts()
    {
        return $this->scoped(StockAdjustment::query())
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
    }

    #[Computed]
    public function adjustments()
    {
        $term = trim($this->search);

        return $this->scoped(StockAdjustment::query())
            ->with('location')
            ->withCount('items')
            ->when($term !== '', fn($q) => $q->where(fn($q) => $q
                ->where('adjustment_no', 'like', $this->like($term))
                ->orWhere('note', 'like', $this->like($term))))
            ->when($this->status !== '', fn($q) => $q->where('status', $this->status))
            ->latest()
            ->paginate($this->perPage);
    }

    /* ---------------------------------------------------------------
     |  Detail modal
     | --------------------------------------------------------------- */

    /** ['adj' => model, 'rows' => Collection, 'stats' => array] */
    #[Computed]
    public function detail(): ?array
    {
        if (! $this->viewId) {
            return null;
        }

        $adj = StockAdjustment::with([
            'location',
            'items.variant.product',
            'items.variant.color',
            'items.variant.size',
        ])->find($this->viewId);

        if (! $adj) {
            return null;
        }

        $stats = ['total' => 0, 'plus' => 0, 'minus' => 0, 'net' => 0, 'value' => 0.0];

        $rows = $adj->items->map(function ($i) use (&$stats) {
            $d = (int) $i->difference_qty;
            $stats['total']++;
            $stats['net'] += $d;
            $d > 0 ? $stats['plus'] += $d : $stats['minus'] += $d;
            $stats['value'] += $d * (float) ($i->unit_cost ?? 0);

            return $this->variantInfo($i->variant) + [
                'qty_before' => (int) $i->qty_before,
                'qty_after'  => (int) $i->qty_after,
                'diff'       => $d,
                'unit_cost'  => $i->unit_cost,
                'note'       => $i->note,
            ];
        })->sortBy('name')->values();

        return ['adj' => $adj, 'rows' => $rows, 'stats' => $stats];
    }

    public function openView(string $id): void
    {
        $this->viewId = $id;
        unset($this->detail);
    }

    public function closeView(): void
    {
        $this->viewId = null;
        unset($this->detail);
    }

    /* ---------------------------------------------------------------
     |  Create / edit
     | --------------------------------------------------------------- */

    public function openCreate(): void
    {
        $this->resetForm();

        if ($this->locations->count() === 1) {
            $this->formLocationId = (string) $this->locations->first()->id;
        }

        $this->showForm = true;
    }

    public function openEdit(string $id): void
    {
        $adj = StockAdjustment::with(['items.variant.product', 'items.variant.color', 'items.variant.size'])->find($id);

        if (! $adj || $adj->status !== 'draft') {
            $this->notify('error', __('Only draft adjustments can be changed.'));
            return;
        }

        $this->resetForm();
        $this->editingId = (string) $adj->id;
        $this->formLocationId = (string) $adj->location_id;
        $this->formReason = in_array($adj->reason, $this->manualReasons(), true) ? $adj->reason : '';
        $this->formNote = (string) $adj->note;

        $system = $this->systemQuantities((int) $adj->location_id, $adj->items->pluck('variant_id')->all());

        foreach ($adj->items as $i) {
            $row = $this->formRow($i->variant, $system[$i->variant_id] ?? 0);
            $row['qty'] = (string) $i->qty_after;
            $row['cost'] = $i->unit_cost !== null ? (string) $i->unit_cost : '';
            $row['note'] = (string) $i->note;

            $this->items[$i->variant_id] = $row;
        }

        $this->closeView();
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->reset(
            'editingId',
            'formLocationId',
            'formReason',
            'formNote',
            'items',
            'productSearch',
            'activeProductId',
            'variantSearch',
        );
    }

    /** the location changed: refresh the system quantity of every line */
    public function updatedFormLocationId(): void
    {
        $system = $this->systemQuantities((int) $this->formLocationId, array_keys($this->items));

        foreach ($this->items as $id => $row) {
            $this->items[$id]['system'] = $system[$id] ?? 0;
        }

        $this->forgetPicker();
    }

    /* ---------------------------------------------------------------
     |  Step 1: product   Step 2: variants   Step 3: quantities
     | --------------------------------------------------------------- */

    public function selectProduct(string $productId): void
    {
        $this->activeProductId = $productId;
        $this->productSearch = '';
        $this->variantSearch = '';
        $this->forgetPicker();
    }

    public function clearProduct(): void
    {
        $this->reset('activeProductId', 'variantSearch');
        $this->forgetPicker();
    }

    /** step 1 list: products matching the name or any of their variants' SKU / barcode */
    #[Computed]
    public function productResults(): Collection
    {
        if ($this->formLocationId === '') {
            return collect();
        }

        $term = trim($this->productSearch);
        $like = $this->like($term);

        $added = collect($this->items)->countBy('product_id');

        return Product::query()
            ->whereHas('variants')
            ->withCount('variants')
            ->when($term !== '', fn($q) => $q->where(fn($q) => $q
                ->where('name_en', 'like', $like)
                ->orWhere('name_kh', 'like', $like)
                ->orWhereHas('variants', fn($v) => $v
                    ->where('sku', 'like', $like)
                    ->orWhere('barcode', 'like', $like))))
            ->orderBy('name_en')
            ->limit(self::PICKER_LIMIT)
            ->get()
            ->map(fn($p) => [
                'id'       => (string) $p->id,
                'name'     => $p->name_en ?? __('Unknown product'),
                'name_kh'  => $p->name_kh,
                'image'    => $this->imageUrl($p),
                'variants' => (int) $p->variants_count,
                'added'    => (int) ($added[(string) $p->id] ?? 0),
            ]);
    }

    #[Computed]
    public function activeProduct(): ?Product
    {
        return $this->activeProductId ? Product::find($this->activeProductId) : null;
    }

    /** step 2 list: variants of the chosen product, with stock at the location */
    #[Computed]
    public function variantResults(): Collection
    {
        if (! $this->activeProductId || $this->formLocationId === '') {
            return collect();
        }

        $term = trim($this->variantSearch);
        $like = $this->like($term);

        $variants = Variant::query()
            ->with(self::VARIANT_WITH)
            ->where('product_id', $this->activeProductId)
            ->when($term !== '', fn($q) => $q->where(fn($q) => $q
                ->where('sku', 'like', $like)
                ->orWhere('barcode', 'like', $like)
                ->orWhereHas('color', fn($c) => $c->where('name_en', 'like', $like))
                ->orWhereHas('size', fn($s) => $s->where('name_en', 'like', $like))))
            ->orderBy('sku')
            ->get();

        $system = $this->systemQuantities((int) $this->formLocationId, $variants->pluck('id')->all());

        return $variants->map(fn($v) => $this->variantInfo($v) + [
            'barcode' => $v->barcode,
            'system'  => $system[$v->id] ?? 0,
            'added'   => isset($this->items[$v->id]),
        ]);
    }

    /** Enter in the product search: an exact SKU / barcode (e.g. a scanner) adds that variant */
    public function addByCode(): void
    {
        $code = trim($this->productSearch);

        if ($code === '' || $this->formLocationId === '') {
            return;
        }

        $variant = Variant::where(fn($q) => $q->where('sku', $code)->orWhere('barcode', $code))->first();

        if ($variant) {
            if (isset($this->items[$variant->id])) {
                $this->notify('error', __(':sku is already in the list.', ['sku' => $variant->sku]));
            } else {
                $this->addVariant((string) $variant->id);
                $this->notify('success', __(':sku added.', ['sku' => $variant->sku]));
            }
            $this->productSearch = '';
            return;
        }

        // no exact code: choose the product if only one matches
        if ($this->productResults->count() === 1) {
            $this->selectProduct($this->productResults->first()['id']);
        }
    }

    public function toggleVariant(string $variantId): void
    {
        isset($this->items[$variantId])
            ? $this->removeVariant($variantId)
            : $this->addVariant($variantId);
    }

    public function addVariant(string $variantId): void
    {
        if ($this->formLocationId === '' || isset($this->items[$variantId])) {
            return;
        }

        $variant = Variant::with(self::VARIANT_WITH)->find($variantId);

        if (! $variant) {
            return;
        }

        $system = $this->systemQuantities((int) $this->formLocationId, [$variantId]);

        $this->items[$variantId] = $this->formRow($variant, $system[$variantId] ?? 0);
        $this->resetErrorBag('items');
        $this->forgetPicker();
    }

    /** add every listed (filtered) variant of the chosen product that is not added yet */
    public function addAllVariants(): void
    {
        $ids = $this->variantResults->where('added', false)->pluck('variant_id')->all();

        if ($ids === []) {
            return;
        }

        $variants = Variant::with(self::VARIANT_WITH)->whereIn('id', $ids)->get();
        $system = $this->systemQuantities((int) $this->formLocationId, $ids);

        foreach ($variants as $v) {
            $this->items[$v->id] = $this->formRow($v, $system[$v->id] ?? 0);
        }

        $this->resetErrorBag('items');
        $this->forgetPicker();
    }

    public function removeVariant(string $variantId): void
    {
        unset($this->items[$variantId]);
        $this->resetErrorBag("items.{$variantId}.*");
        $this->forgetPicker();
    }

    /** remove every line of one product */
    public function removeProduct(string $productId): void
    {
        $this->items = array_filter($this->items, fn($r) => ($r['product_id'] ?? '') !== $productId);
        $this->forgetPicker();
    }

    private function forgetPicker(): void
    {
        unset($this->productResults, $this->variantResults, $this->activeProduct);
    }

    private function formRow($variant, int $system): array
    {
        $info = $this->variantInfo($variant);

        return [
            'variant_id'    => (string) $variant->id,
            'product_id'    => (string) $variant->product_id,
            'product_name'  => $info['name'],
            'product_image' => $this->imageUrl($variant->product),
            'sku'           => $info['sku'],
            'name'          => $info['name'],
            'meta'          => $info['meta'],
            'color_code'    => $info['color_code'],
            'image'         => $info['image'],
            'system'        => $system,
            'qty'           => (string) $system,
            'cost'          => '',
            'note'          => '',
        ];
    }

    public function save()
    {
        $user = auth()->user();

        $this->validate([
            'formLocationId' => ['required', Rule::exists('stock_locations', 'id')->where('client_id', $user->client_id)],
            'formReason'     => ['required', Rule::in($this->manualReasons())],
            'formNote'       => ['nullable', 'string', 'max:1000'],
            'items'          => ['required', 'array', 'min:1'],
            'items.*.qty'    => ['required', 'integer', 'min:0', 'max:9999999'],
            'items.*.cost'   => ['nullable', 'numeric', 'min:0'],
            'items.*.note'   => ['nullable', 'string', 'max:255'],
        ], [
            'formLocationId.required' => __('Please select a stock location.'),
            'formLocationId.exists'   => __('The selected stock location does not exist or does not belong to your client.'),
            'formReason.required'     => __('Please select an adjustment reason.'),
            'formReason.in'           => __('The adjustment reason must be damaged, expired, lost, found, or other.'),
            'items.required'          => __('Add at least one product to adjust.'),
            'items.min'               => __('Add at least one product to adjust.'),
            'items.*.qty.required'    => __('Enter the new quantity.'),
            'items.*.qty.integer'     => __('Whole number, 0 or more.'),
            'items.*.qty.min'         => __('Whole number, 0 or more.'),
            'items.*.qty.max'         => __('Whole number, 0 or more.'),
            'items.*.cost.numeric'    => __('The unit cost must be a valid number.'),
            'items.*.cost.min'        => __('The unit cost must be at least 0.'),
        ]);

        $locationId = (int) $this->formLocationId;
        $variantIds = array_keys($this->items);

        // variants must really exist (and belong to this client through the model scope)
        if (Variant::whereIn('id', $variantIds)->count() !== count($variantIds)) {
            $this->addError('items', __('One or more selected product variants do not exist.'));
            return null;
        }

        $system = $this->systemQuantities($locationId, $variantIds);

        $changes = collect($this->items)->filter(fn($r, $id) => (int) $r['qty'] !== ($system[$id] ?? 0));

        if ($changes->isEmpty()) {
            $this->addError('items', __('Change at least one quantity, or the adjustment would do nothing.'));
            return null;
        }

        try {
            $adj = DB::transaction(function () use ($user, $locationId, $system) {
                if ($this->editingId) {
                    $adj = StockAdjustment::lockForUpdate()->findOrFail($this->editingId);

                    if ($adj->status !== 'draft') {
                        throw new StockException(__('Only draft adjustments can be changed.'));
                    }

                    $adj->update([
                        'location_id' => $locationId,
                        'reason'      => $this->formReason,
                        'note'        => trim($this->formNote) ?: null,
                    ]);
                    $adj->items()->delete();
                } else {
                    $adj = StockAdjustment::create([
                        'client_id'     => $user->client_id,
                        'location_id'   => $locationId,
                        'adjustment_no' => CodeGenerator::generate($user->client_id, 'stock_adjustment', 'ADJ'),
                        'reason'        => $this->formReason,
                        'status'        => 'draft',
                        'note'          => trim($this->formNote) ?: null,
                        'created_by'    => $user->id,
                    ]);
                }

                // draft snapshot only; the real before/after is recalculated on approve
                foreach ($this->items as $id => $row) {
                    $before = $system[$id] ?? 0;
                    $after = (int) $row['qty'];

                    $adj->items()->create([
                        'variant_id'     => (string) $id,
                        'qty_before'     => $before,
                        'qty_after'      => $after,
                        'difference_qty' => $after - $before,
                        'unit_cost'      => filled($row['cost'] ?? null) ? (float) $row['cost'] : null,
                        'note'           => filled($row['note'] ?? null) ? mb_substr(trim($row['note']), 0, 255) : null,
                    ]);
                }

                return $adj;
            });
        } catch (StockException $e) {
            $this->notify('error', $e->getMessage());
            return null;
        }

        $wasEditing = (bool) $this->editingId;

        $this->showForm = false;
        $this->resetForm();

        // a new draft is created "today": make sure the user can see it
        if (! $wasEditing && $this->range && ! $adj->created_at->between(...$this->range)) {
            $this->setPeriod('day');
        }

        unset($this->adjustments, $this->statusCounts, $this->detail);

        $this->notify('success', $wasEditing
            ? __('Stock adjustment :no updated.', ['no' => $adj->adjustment_no])
            : __('Stock adjustment :no created.', ['no' => $adj->adjustment_no]));

        $this->openView((string) $adj->id);

        return null;
    }

    /* ---------------------------------------------------------------
     |  Row actions (always confirmed first)
     | --------------------------------------------------------------- */

    #[Computed]
    public function confirmAdjustment(): ?StockAdjustment
    {
        return $this->confirmId ? StockAdjustment::with('location')->withCount('items')->find($this->confirmId) : null;
    }

    public function askConfirm(string $action, $id): void
    {
        abort_unless(in_array($action, ['approve', 'cancel', 'delete'], true), 400);

        $this->confirmAction = $action;
        $this->confirmId = $id;
        unset($this->confirmAdjustment);
    }

    public function closeConfirm(): void
    {
        $this->reset('confirmAction', 'confirmId');
    }

    public function runConfirmed(StockService $service): void
    {
        $adj = StockAdjustment::find($this->confirmId);
        $action = $this->confirmAction;
        $this->closeConfirm();

        if (! $adj) {
            $this->notify('error', __('This stock adjustment no longer exists.'));
            return;
        }

        try {
            switch ($action) {
                case 'approve':
                    abort_unless($this->canApprove, 403, 'User does not have the right permissions.');
                    $service->approveAdjustment($adj, auth()->id());
                    $this->notify('success', __('Stock adjustment :no approved. Stock levels have been updated.', ['no' => $adj->adjustment_no]));
                    break;

                case 'cancel':
                    if ($adj->status !== 'draft') {
                        throw new StockException(__('Only draft adjustments can be changed.'));
                    }
                    $adj->update(['status' => 'cancelled']);
                    $this->notify('success', __('Stock adjustment :no cancelled.', ['no' => $adj->adjustment_no]));
                    break;

                case 'delete':
                    if (! in_array($adj->status, ['draft', 'cancelled'], true)) {
                        throw new StockException(__('An approved adjustment cannot be deleted.'));
                    }
                    $no = $adj->adjustment_no;
                    $adj->delete(); // items cascade
                    if ($this->viewId === (string) $adj->id) {
                        $this->viewId = null;
                    }
                    $this->notify('success', __('Stock adjustment :no deleted.', ['no' => $no]));
                    break;
            }
        } catch (StockException $e) {
            $this->notify('error', $e->getMessage());
        }

        unset($this->adjustments, $this->statusCounts, $this->detail);
    }

    /* ---------------------------------------------------------------
     |  Helpers
     | --------------------------------------------------------------- */

    /** "%term%" with LIKE wildcards in the term escaped */
    private function like(string $term): string
    {
        return '%' . addcslashes($term, '%_\\') . '%';
    }

    /** variant_id => system quantity at a location */
    private function systemQuantities(int $locationId, array $variantIds): array
    {
        if ($locationId === 0 || $variantIds === []) {
            return [];
        }

        return Stock::query()
            ->where('location_id', $locationId)
            ->whereIn('variant_id', $variantIds)
            ->pluck('quantity', 'variant_id')
            ->map(fn($q) => (int) $q)
            ->all();
    }

    private function variantInfo($variant): array
    {
        $product = $variant?->product;

        return [
            'variant_id' => (string) ($variant?->id ?? ''),
            'sku'        => (string) ($variant?->sku ?? '—'),
            'name'       => $product?->name_en ?? $variant?->sku ?? __('Unknown product'),
            'name_kh'    => $product?->name_kh,
            'meta'       => collect([$variant?->color?->name_en, $variant?->size?->name_en])->filter()->implode(' · '),
            'color_code' => $variant?->color?->code,
            'image'      => $this->imageUrl($variant) ?? $this->imageUrl($product),
        ];
    }

    /** image url of a product (used by the view) */
    public function productImage($product): ?string
    {
        return $this->imageUrl($product);
    }

    private function rawImage($model): ?string
    {
        if (! $model) {
            return null;
        }

        $attributes = $model->getAttributes();

        foreach (self::IMAGE_COLUMNS as $column) {
            $path = $attributes[$column] ?? null;

            if (is_string($path) && trim($path) !== '') {
                return trim($path);
            }
        }

        return null;
    }

    private function imageUrl($model): ?string
    {
        $path = $this->rawImage($model);

        if (! $path) {
            return null;
        }

        if (str_starts_with($path, 'http')) {
            return $path;
        }

        return app(ImageUploadService::class)->url($path) ?: Storage::url($path);
    }

    private function notify(string $type, string $message): void
    {
        $this->dispatch('notify', type: $type, message: $message);
    }

    public function render()
    {
        return view('livewire.admin.inventory.stock-adjustment-list');
    }
}
