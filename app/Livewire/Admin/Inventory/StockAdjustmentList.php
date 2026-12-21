<?php

namespace App\Livewire\Admin\Inventory;

use App\Exceptions\StockException;
use App\Livewire\Concerns\WithAlerts;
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
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Stock Adjustments')]
class StockAdjustmentList extends Component
{
    use WithAlerts, WithPagination;

    public const PER_PAGE = [10, 15, 25, 50];
    public const PERIODS = ['all', 'day', 'week', 'month', 'custom'];
    private const APPROVE_PERMISSION = 'stock-adjustments.approve';
    private const MANUAL_REASONS = ['damaged', 'expired', 'lost', 'found', 'other'];
    private const VARIANT_WITH = ['product', 'color', 'size'];
    private const PICKER_LIMIT = 20;

    #[Url(except: '')]
    public string $search = '';
    #[Url(except: '')]
    public string $status = '';
    #[Url(as: 'location', except: '')]
    public string $locationId = '';
    #[Url(except: '')]
    public string $reason = '';
    #[Url(except: 'day')]
    public string $period = 'day';
    #[Url(except: '')]
    public string $anchor = '';
    #[Url(as: 'from', except: '')]
    public string $dateFrom = '';
    #[Url(as: 'to', except: '')]
    public string $dateTo = '';
    #[Url(except: 15)]
    public int $perPage = 15;

    public bool $showForm = false;
    public ?string $editingId = null;
    public $formLocationId = '';
    public string $formReason = '';
    public string $formNote = '';
    public string $productSearch = '';
    public ?string $activeProductId = null;
    public string $variantSearch = '';
    public array $items = []; // keyed by variant_id
    public ?string $viewId = null;

    /* ---------- filters ---------- */

    public function updated(string $property): void
    {
        if (! in_array($this->perPage, self::PER_PAGE, true)) {
            $this->perPage = 15;
        }
        if (! in_array($this->period, self::PERIODS, true)) {
            $this->period = 'day';
        }
        if (in_array($property, ['search', 'status', 'locationId', 'reason', 'period', 'anchor', 'dateFrom', 'dateTo', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'status', 'locationId', 'reason', 'period', 'anchor', 'dateFrom', 'dateTo');
        $this->resetPage();
    }

    public function setPeriod(string $period): void
    {
        $this->period = in_array($period, self::PERIODS, true) ? $period : 'day';
        $this->reset('anchor', 'dateFrom', 'dateTo');
        $this->resetPage();
    }

    public function shift(int $direction): void
    {
        $step = $direction < 0 ? -1 : 1;
        $date = match ($this->period) {
            'day'   => $this->anchorDate()->addDays($step),
            'week'  => $this->anchorDate()->addWeeks($step),
            'month' => $this->anchorDate()->addMonthsNoOverflow($step),
            default => null,
        };

        if ($date) {
            $this->anchor = $date->isToday() ? '' : $date->toDateString();
            $this->resetPage();
        }
    }

    private function parseDate(string $value): ?CarbonImmutable
    {
        try {
            return $value === '' ? null : (CarbonImmutable::createFromFormat('!Y-m-d', $value) ?: null);
        } catch (\Throwable) {
            return null;
        }
    }

    private function anchorDate(): CarbonImmutable
    {
        return $this->parseDate($this->anchor) ?? CarbonImmutable::today();
    }

    #[Computed]
    public function range(): ?array
    {
        $d = $this->anchorDate();

        if ($this->period === 'custom') {
            $from = $this->parseDate($this->dateFrom)?->startOfDay();
            $to = $this->parseDate($this->dateTo)?->endOfDay();

            if ($from && $to && $from->greaterThan($to)) {
                [$from, $to] = [$to->startOfDay(), $from->endOfDay()];
            }

            return $from || $to ? [$from, $to] : null;
        }

        return match ($this->period) {
            'day'   => [$d->startOfDay(), $d->endOfDay()],
            'week'  => [$d->startOfWeek(), $d->endOfWeek()],
            'month' => [$d->startOfMonth(), $d->endOfMonth()],
            default => null,
        };
    }

    #[Computed]
    public function periodLabel(): string
    {
        if (! $this->range) {
            return __('All time');
        }

        [$from, $to] = $this->range;

        return match ($this->period) {
            'day'   => $from->translatedFormat('D, d M Y'),
            'month' => $from->translatedFormat('F Y'),
            default => ($from?->translatedFormat('d M Y') ?? '…') . ' – ' . ($to?->translatedFormat('d M Y') ?? '…'),
        };
    }

    /* ---------- list data ---------- */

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

    #[Computed]
    public function canApprove(): bool
    {
        return (bool) auth()->user()?->can(self::APPROVE_PERMISSION);
    }

    #[Computed]
    public function locations()
    {
        return StockLocation::query()->orderBy('name_en')->get(['id', 'name_en', 'name_kh', 'code']);
    }

    private function scoped($query)
    {
        return $query
            ->when($this->locationId !== '', fn($q) => $q->where('location_id', $this->locationId))
            ->when($this->reason !== '', fn($q) => $q->where('reason', $this->reason))
            ->when($this->range, function ($q, $range) {
                [$from, $to] = $range;
                if ($from) {
                    $q->whereRaw('COALESCE(approved_at, created_at) >= ?', [$from->toDateTimeString()]);
                }
                if ($to) {
                    $q->whereRaw('COALESCE(approved_at, created_at) <= ?', [$to->toDateTimeString()]);
                }
            });
    }

    #[Computed]
    public function statusCounts()
    {
        return $this->scoped(StockAdjustment::query())
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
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

    /* ---------- detail ---------- */

    #[Computed]
    public function detail(): ?array
    {
        $adj = $this->viewId
            ? StockAdjustment::with(['location', 'items.variant.product', 'items.variant.color', 'items.variant.size'])->find($this->viewId)
            : null;

        if (! $adj) {
            return null;
        }

        $rows = $adj->items->map(fn($i) => $this->variantInfo($i->variant) + [
            'qty_before' => (int) $i->qty_before,
            'qty_after'  => (int) $i->qty_after,
            'diff'       => (int) $i->difference_qty,
            'value'      => (int) $i->difference_qty * (float) ($i->unit_cost ?? 0),
            'note'       => $i->note,
        ])->sortBy('name')->values();

        return ['adj' => $adj, 'rows' => $rows];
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

    /* ---------- create / edit ---------- */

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
            $this->toast('error', __('Only draft adjustments can be changed.'));
            return;
        }

        $this->resetForm();
        $this->editingId = (string) $adj->id;
        $this->formLocationId = (string) $adj->location_id;
        $this->formReason = in_array($adj->reason, self::MANUAL_REASONS, true) ? $adj->reason : '';
        $this->formNote = (string) $adj->note;

        $system = $this->systemQuantities((int) $adj->location_id, $adj->items->pluck('variant_id')->all());

        foreach ($adj->items as $i) {
            $this->items[$i->variant_id] = array_merge($this->formRow($i->variant, $system[$i->variant_id] ?? 0), [
                'qty'  => (string) $i->qty_after,
                'cost' => (string) ($i->unit_cost ?? ''),
                'note' => (string) $i->note,
            ]);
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
        $this->reset('editingId', 'formLocationId', 'formReason', 'formNote', 'items', 'productSearch', 'activeProductId', 'variantSearch');
    }

    public function updatedFormLocationId(): void
    {
        $system = $this->systemQuantities((int) $this->formLocationId, array_keys($this->items));

        foreach ($this->items as $id => $row) {
            $this->items[$id]['system'] = $system[$id] ?? 0;
        }

        $this->forgetPicker();
    }

    public function selectProduct(string $productId): void
    {
        $this->activeProductId = $productId;
        $this->reset('productSearch', 'variantSearch');
        $this->forgetPicker();
    }

    public function clearProduct(): void
    {
        $this->reset('activeProductId', 'variantSearch');
        $this->forgetPicker();
    }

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
            ->when($term !== '', fn($q) => $q->where(fn($q) => $q
                ->where('name_en', 'like', $like)
                ->orWhere('name_kh', 'like', $like)
                ->orWhereHas('variants', fn($v) => $v->where('sku', 'like', $like)->orWhere('barcode', 'like', $like))))
            ->orderBy('name_en')
            ->limit(self::PICKER_LIMIT)
            ->get()
            ->map(fn($p) => [
                'id'    => (string) $p->id,
                'name'  => $p->name_en ?? __('Unknown product'),
                'image' => $this->imageUrl($p),
                'added' => (int) ($added[(string) $p->id] ?? 0),
            ]);
    }

    #[Computed]
    public function activeProduct(): ?Product
    {
        return $this->activeProductId ? Product::find($this->activeProductId) : null;
    }

    #[Computed]
    public function variantResults(): Collection
    {
        if (! $this->activeProductId || $this->formLocationId === '') {
            return collect();
        }

        $term = trim($this->variantSearch);
        $like = $this->like($term);

        $variants = Variant::with(self::VARIANT_WITH)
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
            'system' => $system[$v->id] ?? 0,
            'added'  => isset($this->items[$v->id]),
        ]);
    }

    public function addByCode(): void
    {
        $code = trim($this->productSearch);

        if ($code === '' || $this->formLocationId === '') {
            return;
        }

        $variant = Variant::where(fn($q) => $q->where('sku', $code)->orWhere('barcode', $code))->first();

        if (! $variant) {
            if ($this->productResults->count() === 1) {
                $this->selectProduct($this->productResults->first()['id']);
            }
            return;
        }

        if (isset($this->items[$variant->id])) {
            $this->toast('error', __(':sku is already in the list.', ['sku' => $variant->sku]));
        } else {
            $this->addVariant((string) $variant->id);
            $this->toast('success', __(':sku added.', ['sku' => $variant->sku]));
        }

        $this->productSearch = '';
    }

    public function toggleVariant(string $variantId): void
    {
        isset($this->items[$variantId]) ? $this->removeVariant($variantId) : $this->addVariant($variantId);
    }

    public function addVariant(string $variantId): void
    {
        $this->addMany([$variantId]);
    }

    public function addAllVariants(): void
    {
        $this->addMany($this->variantResults->where('added', false)->pluck('variant_id')->all());
    }

    private function addMany(array $ids): void
    {
        $ids = array_values(array_filter($ids, fn($id) => ! isset($this->items[$id])));

        if ($ids === [] || $this->formLocationId === '') {
            return;
        }

        $system = $this->systemQuantities((int) $this->formLocationId, $ids);

        foreach (Variant::with(self::VARIANT_WITH)->whereIn('id', $ids)->get() as $v) {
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

    public function askRemoveProduct(string $productId): void
    {
        $this->confirm('stock-adjustment-remove-product', __('Remove this product?'), __('All its variants will be removed from the list.'), ['productId' => $productId], true, __('Remove'));
    }

    #[On('stock-adjustment-remove-product')]
    public function removeProduct(string $productId): void
    {
        $this->items = array_filter($this->items, fn($r) => $r['product_id'] !== $productId);
        $this->forgetPicker();
    }

    private function forgetPicker(): void
    {
        unset($this->productResults, $this->variantResults, $this->activeProduct);
    }

    private function formRow($variant, int $system): array
    {
        $info = $this->variantInfo($variant);

        return $info + [
            'product_id'    => (string) $variant->product_id,
            'product_name'  => $info['name'],
            'product_image' => $this->imageUrl($variant->product) ?? $info['image'],
            'system'        => $system,
            'qty'           => (string) $system,
            'cost'          => '',
            'note'          => '',
        ];
    }

    public function save(): void
    {
        $user = auth()->user();

        $this->validate([
            'formLocationId' => ['required', Rule::exists('stock_locations', 'id')->where('client_id', $user->client_id)],
            'formReason'     => ['required', Rule::in(self::MANUAL_REASONS)],
            'formNote'       => ['nullable', 'string', 'max:1000'],
            'items'          => ['required', 'array', 'min:1'],
            'items.*.qty'    => ['required', 'integer', 'min:0', 'max:9999999'],
            'items.*.cost'   => ['nullable', 'numeric', 'min:0'],
            'items.*.note'   => ['nullable', 'string', 'max:255'],
        ], [
            'formLocationId.required' => __('Please select a stock location.'),
            'formReason.required'     => __('Please select an adjustment reason.'),
            'items.required'          => __('Add at least one product to adjust.'),
            'items.*.qty.required'    => __('Enter the new quantity.'),
            'items.*.qty.integer'     => __('Whole number, 0 or more.'),
            'items.*.qty.min'         => __('Whole number, 0 or more.'),
        ]);

        $locationId = (int) $this->formLocationId;
        $ids = array_keys($this->items);

        if (Variant::whereIn('id', $ids)->count() !== count($ids)) {
            $this->addError('items', __('One or more selected product variants do not exist.'));
            return;
        }

        $system = $this->systemQuantities($locationId, $ids);

        if (collect($this->items)->every(fn($r, $id) => (int) $r['qty'] === ($system[$id] ?? 0))) {
            $this->addError('items', __('Change at least one quantity, or the adjustment would do nothing.'));
            return;
        }

        try {
            $adj = DB::transaction(function () use ($user, $locationId, $system) {
                $header = [
                    'location_id' => $locationId,
                    'reason'      => $this->formReason,
                    'note'        => trim($this->formNote) ?: null,
                ];

                if ($this->editingId) {
                    $adj = StockAdjustment::lockForUpdate()->findOrFail($this->editingId);

                    if ($adj->status !== 'draft') {
                        throw new StockException(__('Only draft adjustments can be changed.'));
                    }

                    $adj->update($header);
                    $adj->items()->delete();
                } else {
                    $adj = StockAdjustment::create($header + [
                        'client_id'     => $user->client_id,
                        'adjustment_no' => CodeGenerator::generate($user->client_id, 'stock_adjustment', 'ADJ'),
                        'status'        => 'draft',
                        'created_by'    => $user->id,
                    ]);
                }

                foreach ($this->items as $id => $row) {
                    $before = $system[$id] ?? 0;

                    $adj->items()->create([
                        'variant_id'     => (string) $id,
                        'qty_before'     => $before,
                        'qty_after'      => (int) $row['qty'],
                        'difference_qty' => (int) $row['qty'] - $before,
                        'unit_cost'      => filled($row['cost']) ? (float) $row['cost'] : null,
                        'note'           => filled($row['note']) ? mb_substr(trim($row['note']), 0, 255) : null,
                    ]);
                }

                return $adj;
            });
        } catch (StockException $e) {
            $this->toast('error', $e->getMessage());
            return;
        }

        $wasEditing = (bool) $this->editingId;
        $this->showForm = false;
        $this->resetForm();

        if (! $wasEditing && $this->range && ! $adj->created_at->between(...$this->range)) {
            $this->setPeriod('day');
        }

        unset($this->adjustments, $this->statusCounts);

        $this->toast('success', $wasEditing
            ? __('Stock adjustment :no updated.', ['no' => $adj->adjustment_no])
            : __('Stock adjustment :no created.', ['no' => $adj->adjustment_no]));

        $this->openView((string) $adj->id);
    }

    /* ---------- approve / cancel / delete ---------- */

    public function askConfirm(string $action, $id): void
    {
        abort_unless(in_array($action, ['approve', 'cancel', 'delete'], true), 400);

        [$title, $text, $button] = match ($action) {
            'approve' => [__('Approve this adjustment?'), __('Stock levels are updated right away. This cannot be undone.'), __('Approve')],
            'cancel'  => [__('Cancel this adjustment?'), __('Stock will not be changed. This cannot be undone.'), __('Cancel adjustment')],
            'delete'  => [__('Delete this adjustment?'), __('It will be removed permanently with its lines.'), __('Delete')],
        };

        $this->confirm('stock-adjustment-confirm', $title, $text, ['action' => $action, 'id' => (string) $id], $action !== 'approve', $button);
    }

    #[On('stock-adjustment-confirm')]
    public function runConfirmed(StockService $service, string $action, string $id): void
    {
        $adj = StockAdjustment::find($id);

        if (! $adj) {
            $this->toast('error', __('This stock adjustment no longer exists.'));
            return;
        }

        $no = $adj->adjustment_no;

        try {
            if ($action === 'approve') {
                abort_unless($this->canApprove, 403);
                $service->approveAdjustment($adj, auth()->id());
                $this->toast('success', __('Stock adjustment :no approved. Stock levels have been updated.', ['no' => $no]));
            } elseif ($action === 'cancel') {
                if ($adj->status !== 'draft') {
                    throw new StockException(__('Only draft adjustments can be changed.'));
                }
                $adj->update(['status' => 'cancelled']);
                $this->toast('success', __('Stock adjustment :no cancelled.', ['no' => $no]));
            } elseif ($action === 'delete') {
                if (! in_array($adj->status, ['draft', 'cancelled'], true)) {
                    throw new StockException(__('An approved adjustment cannot be deleted.'));
                }
                $adj->delete();
                if ($this->viewId === $id) {
                    $this->viewId = null;
                }
                $this->toast('success', __('Stock adjustment :no deleted.', ['no' => $no]));
            }
        } catch (StockException $e) {
            $this->toast('error', $e->getMessage());
        }

        unset($this->adjustments, $this->statusCounts, $this->detail);
    }

    /* ---------- helpers ---------- */

    private function like(string $term): string
    {
        return '%' . addcslashes($term, '%_\\') . '%';
    }

    private function systemQuantities(int $locationId, array $variantIds): array
    {
        if ($locationId === 0 || $variantIds === []) {
            return [];
        }

        return Stock::where('location_id', $locationId)->whereIn('variant_id', $variantIds)
            ->pluck('quantity', 'variant_id')->map(fn($q) => (int) $q)->all();
    }

    private function variantInfo($variant): array
    {
        $product = $variant?->product;

        return [
            'variant_id' => (string) ($variant?->id ?? ''),
            'sku' => (string) ($variant?->sku ?? '—'),
            'name' => $product?->name_en ?? $variant?->sku ?? __('Unknown product'),
            'meta' => collect([$variant?->color?->name_en, $variant?->size?->name_en])->filter()->implode(' · ')
                ?: (string) ($variant?->name_en ?? ''),
            'color_code' => $variant?->color?->code,
            'image' => $this->imageUrl($variant) ?? $this->imageUrl($product),
        ];
    }

    /** Product and Variant: image_url = stored path, image_link = external URL */
    private function imageUrl($model): ?string
    {
        if (! $model) {
            return null;
        }

        $path = trim((string) $model->getRawOriginal('image_url'));

        if ($path !== '') {
            return str_starts_with($path, 'http')
                ? $path
                : (app(ImageUploadService::class)->url($path) ?: Storage::url($path));
        }

        return trim((string) $model->getRawOriginal('image_link')) ?: null;
    }

    public function render()
    {
        return view('livewire.admin.inventory.stock-adjustment-list');
    }
}
