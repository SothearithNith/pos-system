<?php

namespace App\Livewire\Admin\Inventory;

use App\Exceptions\StockException;
use App\Livewire\Concerns\WithAlerts;
use App\Models\Stock;
use App\Models\StockCheck;
use App\Services\ImageUploadService;
use App\Services\StockCheckTelegramMessage;
use App\Services\StockService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class StockCheckDetail extends Component
{
    use WithAlerts;

    private const VARIANT_WITH = ['variant.product.category', 'variant.color', 'variant.size'];

    public const PER_PAGE = [25, 50, 100];

    public StockCheck $stockCheck;
    public array $entries = [];
    #[Url(except: '')]
    public string $category = '';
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

    /** last successful draft save, shown in the action bar */
    public ?string $savedAt = null;

    public function mount(StockCheck $stockCheck): void
    {
        $this->stockCheck = $stockCheck->load('location');
        $this->headerNote = (string) $stockCheck->note;
        $this->loadEntries();

        // resuming a draft: show when it was last saved
        if ($this->isCounting()) {
            $last = $this->stockCheck->items()->max('updated_at');

            // matching counts live on the check itself, not in the items table
            if ($this->matchedCounts() !== []) {
                $last = max($last ? Carbon::parse($last) : null, $this->stockCheck->updated_at);
            }

            $this->savedAt = $last ? Carbon::parse($last)->format('d M · H:i') : null;
        }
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

    public function updatedCategory(): void
    {
        $this->page = 1;
    }

    public function showAll(): void
    {
        $this->reset('search', 'filter', 'category');
        $this->page = 1;
    }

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

        $matched = $this->matchedCounts();

        $lines = $stocks->map(function ($stock) use ($stored, $matched) {
            $row = $stored->get($stock->variant_id)
                ?? $this->matchedRow($matched[$stock->variant_id] ?? null);

            return $this->line($stock->variant_id, $stock->variant, $row?->system_qty ?? $stock->quantity, $row, $stock);
        });

        // counted variants that have no stock row (system 0)
        $extra = $stored->reject(fn($row) => $stocks->has($row->variant_id))
            ->map(fn($row) => $this->line($row->variant_id, $row->variant, $row->system_qty, $row));

        return $this->sortLines($lines->concat($extra));
    }

    /** draft counts that equal the system qty: [variant_id => ['qty' => int, 'note' => ?string]] */
    private function matchedCounts(): array
    {
        $raw = $this->stockCheck->getAttribute('matched_counts');

        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }

        return is_array($raw) ? $raw : [];
    }

    /** a saved match, shaped like a stock_check_items row */
    private function matchedRow(?array $match): ?object
    {
        if ($match === null) {
            return null;
        }

        return (object) [
            'system_qty' => (int) $match['qty'],
            'counted_qty' => (int) $match['qty'],
            'difference_qty' => 0,
            'note' => $match['note'] ?? null,
        ];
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
        $category = $product?->category;

        $productImage = $this->imageUrl($product);
        $ownImage = $this->imageUrl($variant);

        $meta = collect([$variant?->color?->name_en, $variant?->size?->name_en])->filter()->implode(' · ');

        return [
            'variant_id' => $variantId,
            'product_id' => (string) ($product?->getKey() ?? "variant-{$variantId}"),
            'category_id' => (string) ($product?->category_id ?? 'none'),
            'category_name' => $this->localized($category) ?? __('Uncategorized'),
            'category_name_alt' => app()->getLocale() === 'km' ? $category?->name_en : $category?->name_kh,
            'sku' => (string) ($variant?->sku ?? '—'),
            'barcode' => (string) ($variant?->barcode ?? ''),
            'name' => $product?->name_en ?? $variant?->sku ?? __('Unknown product'),
            'name_kh' => $product?->name_kh,
            'meta' => $meta !== '' ? $meta : (string) ($variant?->name_en ?? ''),
            'color_code' => $variant?->color?->code,
            'image' => $ownImage ?? $productImage,   // variant image, product image as fallback
            'product_image' => $productImage ?? $ownImage,
            'system_qty' => (int) $systemQty,
            'counted_qty' => $row?->counted_qty,
            'difference_qty' => (int) ($row?->difference_qty ?? 0),
            'note' => $row?->note,
            'min_quantity' => $stock?->min_quantity,
            'avg_cost' => $stock ? (float) $stock->avg_cost : null,
        ];
    }

    /** only the categories that appear in this check */
    #[Computed]
    public function categories(): Collection
    {
        return $this->lines
            ->unique('category_id')
            ->map(fn($l) => [
                'id' => $l['category_id'],
                'name' => $l['category_name'],
                'name_en' => $l['category_name'],   // label, already in the current language
                'name_kh' => $l['category_name_alt'], // sub-label: the other language
            ])
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    private function imageUrl($model): ?string
    {
        if (! $model) {
            return null;
        }

        $path = trim((string) ($model->getRawOriginal('image_url') ?? ''));

        if ($path !== '') {
            if (str_starts_with($path, 'http')) {
                return $path;
            }

            return app(ImageUploadService::class)->url($path) ?: Storage::url($path);
        }

        $link = trim((string) ($model->getRawOriginal('image_link') ?? ''));

        return $link !== '' ? $link : null;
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
            'value' => 0.0,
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
            if ($q !== '' && ! str_contains(mb_strtolower("{$l['sku']} {$l['barcode']} {$l['name']} {$l['name_kh']} {$l['meta']}"), $q)) {
                return false;
            }
            if ($this->category !== '' && $l['category_id'] !== $this->category) {
                return false;
            }
            return match ($this->filter) {
                'pending' => $this->diffOf($l) === null,
                'diff' => ! in_array($this->diffOf($l), [null, 0], true),
                'matched' => $this->diffOf($l) === 0,
                default   => true,
            };
        })->values();
    }

    /** product_id => ['total' => n, 'counted' => n, 'diff' => n] (inside the current search / filter) */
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
    public function paginator(): LengthAwarePaginator
    {
        return new LengthAwarePaginator(
            $this->pageLines,
            $this->filteredLines->count(),
            $this->perPage,
            $this->page,
            [
                'path'  => route('admin.stock-checks.show', $this->stockCheck),
                'query' => array_filter([
                    'search' => $this->search,
                    'filter' => $this->filter !== 'all' ? $this->filter : null,
                    'category' => $this->category,
                ]),
            ],
        );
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
     |  Confirm dialogs (SweetAlert via WithAlerts)
     | --------------------------------------------------------------- */

    public function askStart(): void
    {
        $this->confirm(
            'stock-check-start',
            __('Start counting?'),
            __('Every item at this location will be listed with its system quantity.'),
            [],
            false,
            __('Start counting'),
        );
    }

    public function askCancel(): void
    {
        $this->confirm(
            'stock-check-cancel',
            __('Cancel this stock check?'),
            __('Counts will not be applied to stock. This cannot be undone.'),
            [],
            true,
            __('Yes, cancel it'),
        );
    }

    public function askMatch(): void
    {
        if (! $this->guardCounting()) {
            return;
        }

        $n = $this->filteredLines->filter(fn($l) => $this->qtyOf($l) === null)->count();

        if ($n === 0) {
            $this->toast('info', __('Everything in this list is already counted.'));
            return;
        }

        $this->confirm(
            'stock-check-match',
            __('Mark uncounted items as matching?'),
            trans_choice(
                'The uncounted item in this list will get its system quantity as the counted quantity. Only do this if you checked it.|The :n uncounted items in this list will get their system quantity as the counted quantity. Only do this if you checked them.',
                $n,
                ['n' => number_format($n)],
            ),
            [],
            false,
            __('Mark as matching'),
        );
    }

    /** called by the page when the user clicks a link while there are unsaved counts */
    public function askLeave(string $url): void
    {
        $this->confirm(
            'stock-check-leave',
            __('Leave without saving?'),
            __('You have unsaved counts. They will be lost if you leave this page.'),
            ['url' => $url],
            true,
            __('Leave page'),
        );
    }

    /* ---------------------------------------------------------------
     |  Actions
     | --------------------------------------------------------------- */

    #[On('stock-check-start')]
    public function start(StockService $service): void
    {
        try {
            $service->startCheck($this->stockCheck);
        } catch (StockException $e) {
            $this->toast('error', $e->getMessage());
            return;
        }

        $this->refreshCheck();
        $this->loadEntries();
        StockCheckTelegramMessage::send($this->stockCheck, 'started');
        $this->toast('success', __('Counting started. Enter what you find on the shelf.'));
    }

    #[On('stock-check-leave')]
    public function leave(string $url): void
    {
        // same site only (a plain prefix check would also accept yoursite.com.example.net)
        if ($url !== url('/') && ! str_starts_with($url, rtrim(url('/'), '/') . '/')) {
            $this->toast('error', __('This link cannot be opened.'));
            return;
        }

        $this->js('window.__scSkipGuard = true; Livewire.navigate(' . json_encode($url) . ');');
    }

    /** "Save draft": keep status = counting, stay on the page */
    public function save(): void
    {
        $this->persist(false);
    }

    /** "Save & exit": save the draft, then go back to the list */
    public function saveAndExit()
    {
        if (! $this->persist(false, true)) {
            return null;
        }

        $this->toast('info', __('Draft saved (:done of :total counted). You can continue later.', [
            'done' => number_format($this->stats['counted']),
            'total' => number_format($this->stats['total']),
        ]));

        return $this->redirectRoute('admin.stock-checks', navigate: true);
    }

    /** called by the page every minute while there are unsaved changes; no toast, no page jumps */
    public function autosave(): void
    {
        $this->persist(true);
    }

    private function persist(bool $silent, bool $quiet = false): bool
    {
        if (! $this->guardCounting() || ! $this->validateEntries(! $silent)) {
            return false;
        }

        try {
            DB::transaction(function () {
                $this->deleteClearedCounts();
                $this->saveDraftRows();
            });
        } catch (StockException $e) {
            $this->toast('error', $e->getMessage());
            return false;
        }

        $this->savedAt = now()->format('H:i');
        $this->refreshCheck();
        $this->dispatch('counts-saved');

        if (! $silent && ! $quiet) {
            $this->toast('success', __('Draft saved (:done of :total counted). You can continue later.', [
                'done' => number_format($this->stats['counted']),
                'total' => number_format($this->stats['total']),
            ]));
        }

        return true;
    }

    /**
     * Draft save, so nothing is lost when the user leaves:
     * differences -> stock_check_items
     * matches     -> stock_checks.matched_counts (no item row)
     */
    private function saveDraftRows(): void
    {
        $lines = $this->lines->keyBy('variant_id');
        $matched = [];

        foreach ($this->payload() as $item) {
            $line = $lines->get($item['variant_id']);

            if (! $line) {
                continue;
            }

            if ($item['counted_qty'] === $line['system_qty']) {
                $matched[$item['variant_id']] = ['qty' => $item['counted_qty'], 'note' => $item['note']];
                continue;
            }

            $this->stockCheck->items()->updateOrCreate(
                ['variant_id' => $item['variant_id']],
                [
                    'system_qty' => $line['system_qty'],
                    'counted_qty' => $item['counted_qty'],
                    'difference_qty' => $item['counted_qty'] - $line['system_qty'],
                    'note' => $item['note'],
                ],
            );
        }

        // remove rows that had a difference before and match now
        if ($matched !== []) {
            $this->stockCheck->items()->whereIn('variant_id', array_keys($matched))->delete();
        }

        // touch() also saves the filled attribute and updates updated_at
        $this->stockCheck
            ->forceFill(['matched_counts' => $matched !== [] ? json_encode($matched) : null])
            ->touch();
    }

    /** counts the user emptied after an earlier save are removed from the draft */
    private function deleteClearedCounts(): void
    {
        $valid = $this->lines->pluck('variant_id')->flip();

        $cleared = collect($this->entries)
            ->filter(fn($e, $id) => $valid->has($id) && (! isset($e['qty']) || $e['qty'] === ''))
            ->keys()
            ->map(fn($id) => (string) $id)
            ->all();

        if ($cleared !== []) {
            $this->stockCheck->items()->whereIn('variant_id', $cleared)->delete();
        }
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
        if (! $this->canApprove) {
            $this->showComplete = false;
            $this->toast('error', __('You do not have permission to complete a stock check.'));
            return;
        }

        if (! $this->guardCounting() || ! $this->validateEntries()) {
            $this->showComplete = false;
            return;
        }

        // taken before completing: afterwards only the differences remain
        $summary = $this->stats;

        try {
            DB::transaction(function () use ($service) {
                $this->deleteClearedCounts();
                $this->saveDraftRows();
                $service->completeCheck($this->stockCheck, auth()->id());
                $this->stockCheck->forceFill(['matched_counts' => null])->save();
            });
        } catch (StockException $e) {
            $this->showComplete = false;
            $this->toast('error', $e->getMessage());
            return;
        }

        StockCheckTelegramMessage::send($this->stockCheck, 'completed', $summary);

        $this->showComplete = false;
        $this->entries = [];
        $this->reset('search', 'filter', 'category');
        $this->page = 1;
        $this->refreshCheck();
        $this->dispatch('counts-saved');
        $this->toast('success', __('Stock check completed. Stock levels have been updated.'));
    }

    #[On('stock-check-cancel')]
    public function cancel(): void
    {
        $this->stockCheck->refresh();

        if (! in_array($this->stockCheck->status, ['draft', 'counting'], true)) {
            $this->toast('error', __('Only draft or counting stock checks can be cancelled.'));
            return;
        }

        $this->stockCheck->forceFill(['status' => 'cancelled', 'matched_counts' => null])->save();
        $this->entries = [];
        $this->refreshCheck();
        StockCheckTelegramMessage::send($this->stockCheck, 'cancelled');
        $this->dispatch('counts-saved');
        $this->toast('success', __('Stock check :no cancelled.', ['no' => $this->stockCheck->check_no]));
    }

    /** fill every *uncounted* line of the current filter/search with its system quantity */
    #[On('stock-check-match')]
    public function matchVisible(): void
    {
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
        $this->toast('success', trans_choice(':n item marked as matching. Remember to save.|:n items marked as matching. Remember to save.', $n, ['n' => $n]));
    }

    public function saveNote(): void
    {
        $this->stockCheck->refresh();

        if (! in_array($this->stockCheck->status, ['draft', 'counting'], true)) {
            $this->toast('error', __('A completed or cancelled stock check cannot be edited.'));
            return;
        }

        $this->validate(['headerNote' => ['nullable', 'string', 'max:1000']]);
        $this->stockCheck->update(['note' => trim($this->headerNote) ?: null]);
        $this->editingNote = false;
        $this->toast('success', __('Note updated.'));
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
                'variant_id' => (string) $id,
                'counted_qty' => (int) $e['qty'],
                'note' => filled($e['note'] ?? null) ? mb_substr(trim($e['note']), 0, 255) : null,
            ])
            ->values()
            ->all();
    }

    /** cheap manual validation (fast for thousands of rows); optionally jumps to the first bad row */
    private function validateEntries(bool $navigate = true): bool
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

        if ($navigate) {
            $this->reset('search', 'filter', 'category');
            $this->forgetComputed();
            $index = $this->filteredLines->search(fn($l) => $l['variant_id'] === $firstBad);
            $this->page = $index === false ? 1 : intdiv($index, $this->perPage) + 1;

            $this->toast('error', __('Some counts are not valid. Please fix the highlighted rows.'));
        }

        return false;
    }

    private function guardCounting(): bool
    {
        $this->stockCheck->refresh();

        if (! $this->isCounting()) {
            $this->toast('error', __('This stock check is no longer in "counting" status.'));
            $this->refreshCheck();
            return false;
        }

        return true;
    }

    private function refreshCheck(): void
    {
        $this->stockCheck->refresh()->load('location');
        unset($this->lines, $this->stockCount, $this->categories);
        $this->forgetComputed();
    }

    private function forgetComputed(): void
    {
        unset($this->stats, $this->filteredLines, $this->groupStats, $this->pageLines, $this->differencePreview, $this->paginator);
    }

    public function render()
    {
        // keep the page inside range after counts / filters change
        if ($this->page > $this->lastPage()) {
            $this->page = $this->lastPage();
            unset($this->pageLines, $this->paginator);
        }

        return view('livewire.admin.inventory.stock-check-detail')
            ->title(__('Stock Check') . ' ' . $this->stockCheck->check_no);
    }
    /** name in the current language, falling back to the other one */
    private function localized($model): ?string
    {
        if (! $model) {
            return null;
        }

        return app()->getLocale() === 'km'
            ? ($model->name_kh ?: $model->name_en)
            : ($model->name_en ?: $model->name_kh);
    }
}
