<?php

// app/Livewire/Admin/Inventory/StockCheckDetail.php

namespace App\Livewire\Admin\Inventory;

use App\Exceptions\StockException;
use App\Models\Stock;
use App\Models\StockCheck;
use App\Services\ImageUploadService;
use App\Services\StockService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class StockCheckDetail extends Component
{
    private const VARIANT_WITH = ['variant.product', 'variant.color', 'variant.size'];

    /** columns that may hold the stored image path, first filled one wins */
    private const IMAGE_COLUMNS = ['image', 'image_url'];

    public const PER_PAGE = [25, 50, 100];

    public StockCheck $stockCheck;

    /**
     * What staff typed, keyed by variant_id: ['qty' => int|string|null, 'note' => ?string].
     * Pre-filled for every line while counting so JS receives an object, not an empty array.
     */
    public array $entries = [];

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'all')]
    public string $filter = 'all'; // all | pending | diff | matched

    #[Url(except: 1)]
    public int $page = 1;

    public int $perPage = 50;

    public string $headerNote = '';
    public bool $editingNote = false;

    public bool $showComplete = false;
    public ?string $confirm = null; // start | cancel | match

    public function mount(StockCheck $stockCheck): void
    {
        $this->stockCheck = $stockCheck->load('location');
        $this->headerNote = (string) $stockCheck->note;
        $this->loadEntries();
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }
    public function updatedFilter(): void
    {
        $this->page = 1;
    }

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, self::PER_PAGE, true)) {
            $this->perPage = 50;
        }
        $this->page = 1;
    }

    public function showAll(): void
    {
        $this->reset('search', 'filter');
        $this->page = 1;
    }

    /* ---------- pagination over the in-memory lines ---------- */

    public function lastPage(): int
    {
        return max(1, (int) ceil($this->filteredLines->count() / $this->perPage));
    }

    public function gotoPage($page): void
    {
        $this->page = max(1, min((int) $page, $this->lastPage()));
    }

    public function nextPage(): void
    {
        $this->gotoPage($this->page + 1);
    }
    public function previousPage(): void
    {
        $this->gotoPage($this->page - 1);
    }

    /* ---------------------------------------------------------------
     |  Data
     | --------------------------------------------------------------- */

    /**
     * counting  -> every variant of the location (live from `stocks`) with saved differences merged in
     * otherwise -> only the stored difference rows
     *
     * Sorted by product, then SKU, so the variants of a product stay together.
     */
    #[Computed]
    public function lines(): Collection
    {
        $check = $this->stockCheck;
        $stored = $check->items()->with(self::VARIANT_WITH)->get()->keyBy('variant_id');

        if ($check->status !== 'counting') {
            return $this->sortLines(
                $stored->map(fn($row) => $this->line($row->variant_id, $row->variant, $row->system_qty, $row))
            );
        }

        $stocks = Stock::with(self::VARIANT_WITH)
            ->where('location_id', $check->location_id)
            ->get()
            ->keyBy('variant_id');

        $lines = $stocks->map(function ($stock) use ($stored) {
            $row = $stored->get($stock->variant_id);

            return $this->line($stock->variant_id, $stock->variant, $row?->system_qty ?? $stock->quantity, $row, $stock);
        });

        // counted variants that have no stock row (system 0)
        $extra = $stored->reject(fn($row) => $stocks->has($row->variant_id))
            ->map(fn($row) => $this->line($row->variant_id, $row->variant, $row->system_qty, $row));

        return $this->sortLines($lines->concat($extra));
    }

    /** product name -> product id -> sku */
    private function sortLines(Collection $lines): Collection
    {
        return $lines->sort(fn(array $a, array $b) => [mb_strtolower($a['name']), $a['product_id'], $a['sku']]
            <=> [mb_strtolower($b['name']), $b['product_id'], $b['sku']])->values();
    }

    private function line(string $variantId, $variant, $systemQty, $row = null, $stock = null): array
    {
        $product = $variant?->product;

        $productImage = $this->imageUrl($product);
        $ownImage = $this->imageUrl($variant);

        return [
            'variant_id'     => $variantId,
            // a line without a product is its own group
            'product_id'     => (string) ($product?->getKey() ?? "variant-{$variantId}"),
            'sku'            => (string) ($variant?->sku ?? '—'),
            'name'           => $product?->name_en ?? $variant?->sku ?? __('Unknown product'),
            'name_kh'        => $product?->name_kh,
            'meta'           => collect([$variant?->color?->name_en, $variant?->size?->name_en])->filter()->implode(' · '),
            'color_code'     => $variant?->color?->code,
            'image'          => $ownImage ?? $productImage,   // variant image, product image as fallback
            'own_image'      => $ownImage !== null,
            'product_image'  => $productImage ?? $ownImage,
            'system_qty'     => (int) $systemQty,
            'counted_qty'    => $row?->counted_qty,
            'difference_qty' => (int) ($row?->difference_qty ?? 0),
            'note'           => $row?->note,
            'min_quantity'   => $stock?->min_quantity,
            'avg_cost'       => $stock ? (float) $stock->avg_cost : null,
        ];
    }

    /* ---------- images ---------- */

    /** stored path, read from the raw attributes so accessors cannot interfere */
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

    /** full URL of a model's image, or null */
    private function imageUrl($model): ?string
    {
        $path = $this->rawImage($model);

        if (! $path) {
            return null;
        }

        if (str_starts_with($path, 'http')) {
            return $path;
        }

        // same service as the API, with Storage as a safety net
        return app(ImageUploadService::class)->url($path) ?: Storage::url($path);
    }

    private function isCounting(): bool
    {
        return $this->stockCheck->status === 'counting';
    }

    /** counted qty of a line: what was typed while counting, the stored value otherwise */
    public function qtyOf(array $line): ?int
    {
        if (! $this->isCounting()) {
            return $line['counted_qty'] !== null ? (int) $line['counted_qty'] : null;
        }

        $v = $this->entries[$line['variant_id']]['qty'] ?? null;

        return ($v === null || $v === '' || ! is_numeric($v)) ? null : (int) $v;
    }

    public function diffOf(array $line): ?int
    {
        $qty = $this->qtyOf($line);

        return $qty === null ? null : $qty - $line['system_qty'];
    }

    #[Computed]
    public function stats(): array
    {
        $s = [
            'total' => 0,
            'counted' => 0,
            'pending' => 0,
            'matched' => 0,
            'diff' => 0,
            'net' => 0,
            'plus' => 0,
            'minus' => 0,
            'value' => 0.0
        ];

        foreach ($this->lines as $line) {
            $s['total']++;
            $d = $this->diffOf($line);

            if ($d === null) {
                $s['pending']++;
                continue;
            }

            $s['counted']++;
            if ($d === 0) {
                $s['matched']++;
                continue;
            }

            $s['diff']++;
            $s['net'] += $d;
            $d > 0 ? $s['plus'] += $d : $s['minus'] += $d;
            $s['value'] += $d * ($line['avg_cost'] ?? 0);
        }

        $s['progress'] = $s['total'] ? (int) floor($s['counted'] / $s['total'] * 100) : 0;

        return $s;
    }

    #[Computed]
    public function filteredLines(): Collection
    {
        $q = mb_strtolower(trim($this->search));

        return $this->lines->filter(function (array $l) use ($q) {
            if ($q !== '' && ! str_contains(mb_strtolower("{$l['sku']} {$l['name']} {$l['name_kh']} {$l['meta']}"), $q)) {
                return false;
            }

            return match ($this->filter) {
                'pending' => $this->diffOf($l) === null,
                'diff'    => ! in_array($this->diffOf($l), [null, 0], true),
                'matched' => $this->diffOf($l) === 0,
                default   => true,
            };
        })->values();
    }

    /**
     * Per product (inside the current search / filter):
     * product_id => ['total' => n, 'counted' => n, 'diff' => n]
     */
    #[Computed]
    public function groupStats(): array
    {
        $out = [];

        foreach ($this->filteredLines as $line) {
            $g = &$out[$line['product_id']];
            $g ??= ['total' => 0, 'counted' => 0, 'diff' => 0];

            $g['total']++;
            $d = $this->diffOf($line);

            if ($d !== null) {
                $g['counted']++;
                if ($d !== 0) {
                    $g['diff']++;
                }
            }
            unset($g);
        }

        return $out;
    }

    #[Computed]
    public function pageLines(): Collection
    {
        return $this->filteredLines->forPage($this->page, $this->perPage)->values();
    }

    #[Computed]
    public function differencePreview(): Collection
    {
        return $this->lines
            ->map(fn($l) => $l + ['diff' => $this->diffOf($l)])
            ->filter(fn($l) => ! in_array($l['diff'], [null, 0], true))
            ->sortByDesc(fn($l) => abs($l['diff']))
            ->values();
    }

    #[Computed]
    public function stockCount(): int
    {
        return Stock::where('location_id', $this->stockCheck->location_id)->count();
    }

    #[Computed]
    public function canApprove(): bool
    {
        return (bool) auth()->user()?->can('stock-checks.approve');
    }

    /* ---------------------------------------------------------------
     |  Actions
     | --------------------------------------------------------------- */

    public function start(StockService $service): void
    {
        $this->confirm = null;

        try {
            $service->startCheck($this->stockCheck);
        } catch (StockException $e) {
            $this->notify('error', $e->getMessage());
            return;
        }

        $this->refreshCheck();
        $this->loadEntries();
        $this->notify('success', __('Counting started. Enter what you find on the shelf.'));
    }

    public function save(StockService $service): void
    {
        if (! $this->guardCounting() || ! $this->validateEntries()) {
            return;
        }

        $items = $this->payload();

        if ($items === []) {
            $this->notify('warning', __('Enter at least one counted quantity before saving.'));
            return;
        }

        try {
            $service->saveCounts($this->stockCheck, $items);
        } catch (StockException $e) {
            $this->notify('error', $e->getMessage());
            return;
        }

        $this->refreshCheck();
        $this->dispatch('counts-saved');
        $this->notify('success', trans_choice(':n count saved.|:n counts saved.', count($items), ['n' => count($items)]));
    }

    public function askComplete(): void
    {
        if (! $this->guardCounting() || ! $this->validateEntries()) {
            return;
        }

        $this->showComplete = true;
    }

    public function complete(StockService $service): void
    {
        abort_unless($this->canApprove, 403, 'User does not have the right permissions.');

        if (! $this->guardCounting() || ! $this->validateEntries()) {
            $this->showComplete = false;
            return;
        }

        $items = $this->payload();

        try {
            DB::transaction(function () use ($service, $items) {
                if ($items !== []) {
                    $service->saveCounts($this->stockCheck, $items);
                }
                $service->completeCheck($this->stockCheck, auth()->id());
            });
        } catch (StockException $e) {
            $this->showComplete = false;
            $this->notify('error', $e->getMessage());
            return;
        }

        $this->showComplete = false;
        $this->entries = [];
        $this->reset('search', 'filter');
        $this->page = 1;
        $this->refreshCheck();
        $this->dispatch('counts-saved');
        $this->notify('success', __('Stock check completed. Stock levels have been updated.'));
    }

    public function cancel(): void
    {
        $this->confirm = null;
        $this->stockCheck->refresh();

        if (! in_array($this->stockCheck->status, ['draft', 'counting'], true)) {
            $this->notify('error', __('Only draft or counting stock checks can be cancelled.'));
            return;
        }

        $this->stockCheck->update(['status' => 'cancelled']);
        $this->entries = [];
        $this->refreshCheck();
        $this->dispatch('counts-saved');
        $this->notify('success', __('Stock check cancelled.'));
    }

    /** fill every *uncounted* line of the current filter/search with its system quantity */
    public function matchVisible(): void
    {
        $this->confirm = null;

        if (! $this->guardCounting()) {
            return;
        }

        $n = 0;
        foreach ($this->filteredLines as $line) {
            if ($this->qtyOf($line) === null) {
                $this->entries[$line['variant_id']]['qty'] = $line['system_qty'];
                $n++;
            }
        }

        $this->forgetComputed();
        $this->dispatch('counts-dirty');
        $this->notify('success', trans_choice(':n item marked as matching. Remember to save.|:n items marked as matching. Remember to save.', $n, ['n' => $n]));
    }

    public function saveNote(): void
    {
        $this->stockCheck->refresh();

        if (! in_array($this->stockCheck->status, ['draft', 'counting'], true)) {
            $this->notify('error', __('A completed or cancelled stock check cannot be edited.'));
            return;
        }

        $this->validate(['headerNote' => ['nullable', 'string', 'max:1000']]);
        $this->stockCheck->update(['note' => trim($this->headerNote) ?: null]);
        $this->editingNote = false;
        $this->notify('success', __('Note updated.'));
    }

    /* ---------------------------------------------------------------
     |  Helpers
     | --------------------------------------------------------------- */

    private function loadEntries(): void
    {
        $this->entries = [];
        unset($this->lines);

        if (! $this->isCounting()) {
            return;
        }

        foreach ($this->lines as $l) {
            $this->entries[$l['variant_id']] = ['qty' => $l['counted_qty'], 'note' => $l['note']];
        }
    }

    /** only filled-in rows of variants that really belong to this check */
    private function payload(): array
    {
        $valid = $this->lines->pluck('variant_id')->flip();

        return collect($this->entries)
            ->filter(fn($e, $id) => $valid->has($id) && isset($e['qty']) && $e['qty'] !== '')
            ->map(fn($e, $id) => [
                'variant_id'  => (string) $id,
                'counted_qty' => (int) $e['qty'],
                'note'        => filled($e['note'] ?? null) ? mb_substr(trim($e['note']), 0, 255) : null,
            ])
            ->values()
            ->all();
    }

    /** cheap manual validation (fast for thousands of rows); jumps to the first bad row */
    private function validateEntries(): bool
    {
        $this->resetErrorBag();
        $firstBad = null;

        foreach ($this->entries as $id => $e) {
            $qty = $e['qty'] ?? null;
            if ($qty === null || $qty === '') {
                continue;
            }
            if (filter_var($qty, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 9_999_999]]) === false) {
                $this->addError("entries.{$id}.qty", __('Whole number, 0 or more.'));
                $firstBad ??= (string) $id;
            }
        }

        if ($firstBad === null) {
            return true;
        }

        $this->reset('search', 'filter');
        $this->forgetComputed();
        $index = $this->filteredLines->search(fn($l) => $l['variant_id'] === $firstBad);
        $this->page = $index === false ? 1 : intdiv($index, $this->perPage) + 1;

        $this->notify('error', __('Some counts are not valid. Please fix the highlighted rows.'));

        return false;
    }

    private function guardCounting(): bool
    {
        $this->stockCheck->refresh();

        if (! $this->isCounting()) {
            $this->notify('error', __('This stock check is no longer in "counting" status.'));
            $this->refreshCheck();
            return false;
        }

        return true;
    }

    private function refreshCheck(): void
    {
        $this->stockCheck->refresh()->load('location');
        unset($this->lines, $this->stockCount);
        $this->forgetComputed();
    }

    private function forgetComputed(): void
    {
        unset($this->stats, $this->filteredLines, $this->groupStats, $this->pageLines, $this->differencePreview);
    }

    private function notify(string $type, string $message): void
    {
        $this->dispatch('notify', type: $type, message: $message);
    }

    public function render()
    {
        // keep the page inside range after counts / filters change
        if ($this->page > $this->lastPage()) {
            $this->page = $this->lastPage();
            unset($this->pageLines);
        }

        return view('livewire.admin.inventory.stock-check-detail')
            ->title(__('Stock Check') . ' ' . $this->stockCheck->check_no);
    }
}
