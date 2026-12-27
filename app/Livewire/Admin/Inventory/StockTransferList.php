<?php

namespace App\Livewire\Admin\Inventory;

use App\Exceptions\StockException;
use App\Livewire\Concerns\WithAlerts;
use App\Models\Product;
use App\Models\StockLocation;
use App\Models\StockTransfer;
use App\Models\Variant;
use App\Services\CodeGenerator;
use App\Services\ImageUploadService;
use App\Services\StockService;
use App\Services\StockTransferTelegramMessage;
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
#[Title('Stock Transfer')]
class StockTransferList extends Component
{
    use WithAlerts, WithPagination;

    private const VARIANT_WITH = ['product', 'color', 'size'];
    private const PICKER_LIMIT = 20;

    #[Url(except: '')]
    public string $search = '';
    #[Url(except: '')]
    public string $status = '';
    #[Url(except: '')]
    public string $fromLocation = '';
    #[Url(except: '')]
    public string $toLocation = '';
    #[Url(as: 'from')]
    public string $dateFrom = '';
    #[Url(as: 'to')]
    public string $dateTo = '';
    public int $perPage = 10;

    public bool $showForm = false;
    public ?string $editingId = null;
    public string $formFrom = '';
    public string $formTo = '';
    public string $formNote = '';
    public string $productSearch = '';
    public ?string $activeProductId = null;
    public string $variantSearch = '';
    public array $items = []; // keyed by variant_id
    public ?string $detailId = null;

    /** default: today (unless the URL already carries a date range, even an empty one) */
    public function mount(): void
    {
        if (! request()->has('from') && ! request()->has('to')) {
            $this->dateFrom = $this->dateTo = today()->toDateString();
        }
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status', 'fromLocation', 'toLocation', 'dateFrom', 'dateTo'], true)) {
            $this->resetPage();
        }
    }

    public function setStatus(string $status): void
    {
        $this->status = $this->status === $status ? '' : $status;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'status', 'fromLocation', 'toLocation');
        $this->dateFrom = $this->dateTo = today()->toDateString();
        $this->resetPage();
    }

    /** [from, to] as Y-m-d (either may be null); reversed dates are swapped */
    private function dates(): array
    {
        $ok = fn($v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) !== false ? $v : null;
        [$from, $to] = [$ok($this->dateFrom), $ok($this->dateTo)];

        return $from && $to && $from > $to ? [$to, $from] : [$from, $to];
    }

    /** location + date filters shared by the list and the status counts */
    private function scoped($query)
    {
        [$from, $to] = $this->dates();

        return $query
            ->when($this->fromLocation !== '', fn($q) => $q->where('from_location_id', $this->fromLocation))
            ->when($this->toLocation !== '', fn($q) => $q->where('to_location_id', $this->toLocation))
            ->when($from, fn($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn($q) => $q->whereDate('created_at', '<=', $to));
    }

    /* ---------- list ---------- */

    #[Computed]
    public function locations()
    {
        $clientId = auth()->user()->client_id;
        return StockLocation::where('client_id', $clientId)->orderBy('name_en')->get(['id', 'name_en', 'name_kh', 'code']);
    }

    #[Computed]
    public function counts()
    {
        return $this->scoped(StockTransfer::query())->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
    }

    #[Computed]
    public function transfers()
    {
        $term = trim($this->search);

        return $this->scoped(StockTransfer::query())
            ->with(['fromLocation', 'toLocation'])
            ->withCount('items')
            ->when($this->status !== '', fn($q) => $q->where('status', $this->status))
            ->when($term !== '', fn($q) => $q->where('transfer_no', 'like', $this->like($term)))
            ->latest()
            ->paginate($this->perPage);
    }

    /* ---------- detail ---------- */

    /** ['t' => transfer, 'rows' => Collection] */
    #[Computed]
    public function detail(): ?array
    {
        $t = $this->detailId
            ? StockTransfer::with(['fromLocation', 'toLocation', 'items.variant.product', 'items.variant.color', 'items.variant.size'])->find($this->detailId)
            : null;

        if (! $t) {
            return null;
        }

        return ['t' => $t, 'rows' => $t->items->map(fn($i) => $this->variantInfo($i->variant) + ['qty' => (int) $i->quantity])];
    }

    public function openDetail(string $id): void
    {
        $this->detailId = $id;
        unset($this->detail);
    }

    public function closeDetail(): void
    {
        $this->detailId = null;
        unset($this->detail);
    }

    /* ---------- create / edit ---------- */

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function openEdit(string $id): void
    {
        $t = StockTransfer::with(['items.variant.product', 'items.variant.color', 'items.variant.size'])->find($id);

        if (! $t || $t->status !== 'pending') {
            $this->toast('error', __('Only pending transfers can be changed.'));
            return;
        }

        $this->resetForm();
        $this->editingId = (string) $t->id;
        $this->formFrom = (string) $t->from_location_id;
        $this->formTo = (string) $t->to_location_id;
        $this->formNote = (string) $t->note;

        foreach ($t->items as $i) {
            $this->items[$i->variant_id] = $this->formRow($i->variant, (int) $i->quantity);
        }

        $this->closeDetail();
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->reset('editingId', 'formFrom', 'formTo', 'formNote', 'items', 'productSearch', 'activeProductId', 'variantSearch');
    }

    public function updatedFormFrom(): void
    {
        if ($this->formTo === $this->formFrom) {
            $this->formTo = '';
        }

        $this->forgetPicker();
    }

    public function selectProduct(string $id): void
    {
        $this->activeProductId = $id;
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
        if ($this->formFrom === '') {
            return collect();
        }

        $term = trim($this->productSearch);
        $like = $this->like($term);
        $added = collect($this->items)->countBy('product_id');

        return Product::query()
            ->where('type', 0)
            ->whereHas('variants')
            ->when($term !== '', fn($q) => $q->where(fn($q) => $q
                ->where('name_en', 'like', $like)
                ->orWhere('name_kh', 'like', $like)
                ->orWhereHas('variants', fn($v) => $v->where('sku', 'like', $like)->orWhere('barcode', 'like', $like))))
            ->orderBy('name_en')
            ->limit(self::PICKER_LIMIT)
            ->get()
            ->map(fn($p) => [
                'id' => (string) $p->id,
                'name' => $p->name_en ?? __('Unknown product'),
                'image' => $this->imageUrl($p),
                'added' => (int) ($added[(string) $p->id] ?? 0),
            ]);
    }

    #[Computed]
    public function activeProduct(): ?Product
    {
        return $this->activeProductId ? Product::find($this->activeProductId) : null;
    }

    /** variants of the chosen product with the quantity available at the source */
    #[Computed]
    public function variantResults(): Collection
    {
        if (! $this->activeProductId || $this->formFrom === '') {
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

        $stock = $this->stockAt($variants->pluck('id')->all());

        return $variants->map(fn($v) => $this->variantInfo($v) + [
            'available' => $stock[$v->id] ?? 0,
            'added' => isset($this->items[$v->id]),
        ]);
    }

    /** variant_id => quantity available at the source (for lines already in the form) */
    #[Computed]
    public function available(): array
    {
        return $this->stockAt(array_keys($this->items));
    }

    public function addByCode(): void
    {
        $code = trim($this->productSearch);

        if ($code === '' || $this->formFrom === '') {
            return;
        }

        $variant = Variant::where(fn($q) => $q->where('sku', $code)->orWhere('barcode', $code))->first();

        if (! $variant) {
            if ($this->productResults->count() === 1) {
                $this->selectProduct($this->productResults->first()['id']);
            }
            return;
        }

        $this->addVariant((string) $variant->id);
        $this->productSearch = '';
    }

    public function toggleVariant(string $id): void
    {
        isset($this->items[$id]) ? $this->removeVariant($id) : $this->addVariant($id);
    }

    public function addVariant(string $id): void
    {
        $this->addMany([$id]);
    }

    public function addAllVariants(): void
    {
        $this->addMany($this->variantResults->where('available', '>', 0)->where('added', false)->pluck('variant_id')->all());
    }

    private function addMany(array $ids): void
    {
        $ids = array_values(array_filter($ids, fn($id) => ! isset($this->items[$id])));

        if ($ids === [] || $this->formFrom === '') {
            return;
        }

        $stock = $this->stockAt($ids);

        foreach (Variant::with(self::VARIANT_WITH)->whereIn('id', $ids)->get() as $v) {
            if (($stock[$v->id] ?? 0) < 1) {
                $this->toast('error', __('This item has no stock at the source location.'));
                continue;
            }
            $this->items[$v->id] = $this->formRow($v, 1);
        }

        $this->resetErrorBag('items');
        $this->forgetPicker();
    }

    public function removeVariant(string $id): void
    {
        unset($this->items[$id]);
        $this->resetErrorBag("items.{$id}.*");
        $this->forgetPicker();
    }

    public function askRemoveProduct(string $productId): void
    {
        $this->confirm('stock-transfer-remove-product', __('Remove this product?'), __('All its variants will be removed from the list.'), ['productId' => $productId], true, __('Remove'));
    }

    #[On('stock-transfer-remove-product')]
    public function removeProduct(string $productId): void
    {
        $this->items = array_filter($this->items, fn($r) => $r['product_id'] !== $productId);
        $this->forgetPicker();
    }

    private function forgetPicker(): void
    {
        unset($this->productResults, $this->variantResults, $this->activeProduct, $this->available);
    }

    private function formRow($variant, int $qty): array
    {
        $info = $this->variantInfo($variant);

        return $info + [
            'product_id' => (string) $variant?->product_id,
            'product_name' => $info['name'],
            'product_image' => $this->imageUrl($variant?->product) ?? $info['image'],
            'qty' => (string) $qty,
        ];
    }

    public function save(): void
    {
        $clientId = auth()->user()->client_id;
        $location = Rule::exists('stock_locations', 'id')->where('client_id', $clientId);

        $this->validate([
            'formFrom' => ['required', $location],
            'formTo' => ['required', $location, 'different:formFrom'],
            'formNote' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:9999999'],
        ], [
            'formFrom.required'  => __('Please select the source stock location.'),
            'formTo.required' => __('Please select the destination stock location.'),
            'formTo.different' => __('The destination location must be different from the source location.'),
            'items.required' => __('Please provide at least one stock transfer item.'),
            'items.min' => __('At least one stock transfer item is required.'),
            'items.*.qty.required' => __('The transfer quantity is required for each item.'),
            'items.*.qty.integer' => __('The transfer quantity must be a whole number.'),
            'items.*.qty.min' => __('The transfer quantity must be at least 1.'),
        ]);

        $ids = array_keys($this->items);

        if (Variant::whereIn('id', $ids)->count() !== count($ids)) {
            $this->addError('items', __('One or more selected product variants do not exist.'));
            return;
        }

        // never above the live stock at the source
        $onHand = $this->stockAt($ids);
        $tooMuch = false;

        foreach ($this->items as $id => $row) {
            $have = $onHand[$id] ?? 0;

            if ((int) $row['qty'] > $have) {
                $this->addError("items.{$id}.qty", $have < 1
                    ? __('No stock of this item at the source location.')
                    : __('Only :qty available at the source location.', ['qty' => $have]));
                $tooMuch = true;
            }
        }

        if ($tooMuch) {
            return;
        }

        $lines = collect($this->items)->map(fn($r, $id) => ['variant_id' => (string) $id, 'quantity' => (int) $r['qty']])->values()->all();
        $wasEditing = (bool) $this->editingId;

        try {
            $transfer = DB::transaction(function () use ($clientId, $lines) {
                $header = [
                    'from_location_id' => $this->formFrom,
                    'to_location_id' => $this->formTo,
                    'note' => trim($this->formNote) ?: null,
                ];

                if ($this->editingId) {
                    $transfer = StockTransfer::lockForUpdate()->findOrFail($this->editingId);

                    if ($transfer->status !== 'pending') {
                        throw new StockException(__('Only pending transfers can be changed.'));
                    }

                    $transfer->update($header);
                    $transfer->items()->delete();
                } else {
                    $transfer = StockTransfer::create($header + [
                        'client_id' => $clientId,
                        'transfer_no' => CodeGenerator::generate($clientId, 'stock_transfer', 'TRF'),
                        'status' => 'pending',
                        'created_by' => auth()->id(),
                    ]);
                }

                $transfer->items()->createMany($lines);

                return $transfer;
            });
        } catch (StockException $e) {
            $this->toast('error', $e->getMessage());
            return;
        }

        StockTransferTelegramMessage::send($transfer, $wasEditing ? 'updated' : 'created');

        $this->showForm = false;
        $this->resetForm();
        $this->resetPage();
        unset($this->transfers, $this->counts);

        $this->toast('success', $wasEditing
            ? __('Transfer :no updated.', ['no' => $transfer->transfer_no])
            : __('Transfer :no created.', ['no' => $transfer->transfer_no]));

        $this->openDetail((string) $transfer->id);
    }


    public function askConfirm(string $action, string $id): void
    {
        abort_unless(in_array($action, ['ship', 'receive', 'cancel', 'delete'], true), 400);

        [$title, $text, $button] = match ($action) {
            'ship' => [__('Ship this transfer?'), __('Stock will leave the source location right away.'), __('Ship')],
            'receive' => [__('Receive this transfer?'), __('Stock will be added to the destination location.'), __('Receive')],
            'cancel' => [__('Cancel this transfer?'), __('In-transit stock is returned to the source location.'), __('Cancel transfer')],
            'delete' => [__('Delete this transfer?'), __('It will be removed permanently with its lines.'), __('Delete')],
        };

        $this->confirm('stock-transfer-confirm', $title, $text, ['action' => $action, 'id' => $id], in_array($action, ['cancel', 'delete'], true), $button);
    }

    #[On('stock-transfer-confirm')]
    public function runConfirmed(StockService $service, string $action, string $id): void
    {
        // tells the page to hide the processing screen, whatever happens below
        $this->dispatch('transfer-done');

        $transfer = StockTransfer::find($id);

        if (! $transfer) {
            $this->toast('error', __('This transfer no longer exists.'));
            return;
        }

        $no = $transfer->transfer_no;
        $user = auth()->id();

        try {
            match ($action) {
                'ship' => $service->shipTransfer($transfer, $user),
                'receive' => $service->receiveTransfer($transfer, $user),
                'cancel' => $service->cancelTransfer($transfer, $user),
                'delete' => $this->deleteTransfer($transfer),
            };

            StockTransferTelegramMessage::send($transfer, match ($action) {
                'ship' => 'shipped',
                'receive' => 'received',
                'cancel' => 'cancelled',
                'delete' => 'deleted',
            });

            $this->toast('success', match ($action) {
                'ship' => __('Transfer :no shipped. Stock has left the source location.', ['no' => $no]),
                'receive' => __('Transfer :no received. Stock added to the destination.', ['no' => $no]),
                'cancel' => __('Transfer :no cancelled.', ['no' => $no]),
                'delete' => __('Transfer :no deleted.', ['no' => $no]),
            });
        } catch (StockException $e) {
            $this->toast('error', $e->getMessage());
        }

        if ($action === 'delete' && $this->detailId === $id) {
            $this->detailId = null;
        }

        unset($this->transfers, $this->counts, $this->detail);
    }

    private function deleteTransfer(StockTransfer $transfer): void
    {
        if (! in_array($transfer->status, ['pending', 'cancelled'], true)) {
            throw new StockException(__('Only pending or cancelled transfers can be deleted.'));
        }

        // the message needs the items after they are gone
        $transfer->load(['items.variant.product', 'items.variant.color', 'items.variant.size']);
        $transfer->delete();
    }

    /* ---------- helpers ---------- */

    private function like(string $term): string
    {
        return '%' . addcslashes($term, '%_\\') . '%';
    }

    /** variant_id => quantity at the source location */
    private function stockAt(array $variantIds): array
    {
        if ($this->formFrom === '' || $variantIds === []) {
            return [];
        }

        return DB::table('stocks')
            ->where('location_id', $this->formFrom)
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
        return view('livewire.admin.inventory.stock-transfer-list');
    }
}
