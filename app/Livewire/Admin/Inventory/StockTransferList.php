<?php

namespace App\Livewire\Admin\Inventory;

use App\Exceptions\StockException;
use App\Models\Product;
use App\Models\StockLocation;
use App\Models\StockTransfer;
use App\Models\Variant;
use App\Services\CodeGenerator;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use App\Services\ImageUploadService;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Stock Transfer')]
class StockTransferList extends Component
{
    use WithPagination;

    /* ---------- list filters ---------- */

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $fromLocation = '';

    #[Url(except: '')]
    public string $toLocation = '';

    public int $perPage = 10;

    /* ---------- modals ---------- */

    /** null | form | detail | confirm */
    public ?string $modal = null;

    public ?string $detailId = null;

    public ?string $confirmAction = null;

    public ?string $confirmId = null;

    /* ---------- create / edit form ---------- */

    public ?string $editingId = null;

    public string $from_location_id = '';

    public string $to_location_id = '';

    public ?string $note = null;

    /** each: variant_id, quantity, product_id, product_name, variant_name, sku */
    public array $items = [];

    public string $productSearch = '';

    public ?string $activeProductId = null;

    public function updating($name): void
    {
        if (in_array($name, ['search', 'status', 'fromLocation', 'toLocation', 'perPage'])) {
            $this->resetPage();
        }
    }

    private function imageUrl(?string $path): ?string
    {
        return $path ? app(ImageUploadService::class)->url($path) : null;
    }
    #[Computed]
    public function locations()
    {
        return StockLocation::orderBy('name_en')->get(['id', 'name_en', 'name_kh', 'code']);
    }

    #[Computed]
    public function current(): ?StockTransfer
    {
        $id = $this->modal === 'confirm' ? $this->confirmId : $this->detailId;

        $transfer = $id
            ? StockTransfer::with(['fromLocation', 'toLocation', 'items.variant.product'])->find($id)
            : null;

        foreach ($transfer?->items ?? [] as $item) {
            $item->image = $this->imageUrl($item->variant?->image_url ?: $item->variant?->product?->image_url);
        }

        return $transfer;
    }

    #[Computed]
    public function activeProduct(): ?Product
    {
        $product = $this->activeProductId ? Product::find($this->activeProductId) : null;

        if ($product) {
            $product->image = $this->imageUrl($product->image_url);
        }

        return $product;
    }

    #[Computed]
    public function productResults()
    {
        $s = trim($this->productSearch);

        $products = Product::query()
            ->with('variants:id,product_id,image_url')
            ->when($s !== '', fn($q) => $q->where(
                fn($w) => $w->where('name_en', 'like', "%{$s}%")->orWhere('name_kh', 'like', "%{$s}%")
            ))
            ->orderBy('name_en')
            ->limit(20)
            ->get();

        foreach ($products as $p) {
            $p->image = $this->imageUrl($p->image_url ?: $p->variants->firstWhere('image_url', '!=', null)?->image_url);
        }

        return $products;
    }

    #[Computed]
    public function variantResults()
    {
        if (! $this->activeProductId) {
            return collect();
        }

        $fallback = Product::whereKey($this->activeProductId)->value('image_url');

        $variants = Variant::where('product_id', $this->activeProductId)->orderBy('name_en')->get();

        foreach ($variants as $v) {
            $v->image = $this->imageUrl($v->image_url ?: $fallback);
        }

        return $variants;
    }

    /** variant_id => quantity on hand at the source location */
    #[Computed]
    public function available(): array
    {
        if ($this->from_location_id === '') {
            return [];
        }

        $ids = collect($this->items)->pluck('variant_id')
            ->merge($this->variantResults->map(fn($v) => (string) $v->getKey()))
            ->unique()
            ->values()
            ->all();

        if (! $ids) {
            return [];
        }

        return DB::table('stocks')
            ->where('location_id', $this->from_location_id)
            ->whereIn('variant_id', $ids)
            ->pluck('quantity', 'variant_id')
            ->map(fn($q) => (int) $q)
            ->all();
    }

    /* ---------------------------------------------------------------
     |  Filters
     | --------------------------------------------------------------- */

    public function setStatus(string $status): void
    {
        $this->status = $this->status === $status ? '' : $status;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'status', 'fromLocation', 'toLocation']);
        $this->resetPage();
    }

    /* ---------------------------------------------------------------
     |  Modals
     | --------------------------------------------------------------- */

    public function openDetail(string $id): void
    {
        $this->detailId = $id;
        $this->modal = 'detail';
    }

    public function openConfirm(string $action, string $id): void
    {
        if (! in_array($action, ['ship', 'receive', 'cancel', 'delete'])) {
            return;
        }

        $this->confirmAction = $action;
        $this->confirmId = $id;
        $this->modal = 'confirm';
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->modal = 'form';
    }

    public function openEdit(string $id): void
    {
        $transfer = StockTransfer::with('items.variant.product')->findOrFail($id);

        if ($transfer->status !== 'pending') {
            $this->dispatch('notify', type: 'error', message: __('Only pending transfers can be changed.'));

            return;
        }

        $this->resetForm();

        $this->editingId = (string) $transfer->id;
        $this->from_location_id = (string) $transfer->from_location_id;
        $this->to_location_id = (string) $transfer->to_location_id;
        $this->note = $transfer->note;
        $this->items = $transfer->items->map(fn($i) => $this->lineFor($i->variant, (int) $i->quantity))->all();

        $this->modal = 'form';
    }

    public function closeModal(): void
    {
        $this->reset(['modal', 'detailId', 'confirmAction', 'confirmId']);
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'from_location_id', 'to_location_id', 'note', 'items', 'productSearch', 'activeProductId']);
        $this->resetValidation();
    }

    /* ---------------------------------------------------------------
     |  Form: product -> variants -> quantities
     | --------------------------------------------------------------- */

    public function selectProduct(string $id): void
    {
        $this->activeProductId = $id;
        $this->productSearch = '';
    }

    public function clearProduct(): void
    {
        $this->activeProductId = null;
        $this->productSearch = '';
    }

    public function addItem(string $variantId): void
    {
        if ($this->from_location_id === '') {
            return;
        }

        if ($this->stockAt($variantId) < 1) {
            $this->dispatch('notify', type: 'error', message: __('This item has no stock at the source location.'));

            return;
        }

        $this->pushItem($variantId);
    }

    public function addAllVariants(): void
    {
        if ($this->from_location_id === '') {
            return;
        }

        // only variants that have stock at the source
        foreach ($this->available as $variantId => $onHand) {
            if ($onHand > 0 && $this->variantResults->contains(fn($v) => (string) $v->getKey() === (string) $variantId)) {
                $this->pushItem((string) $variantId);
            }
        }
    }

    private function pushItem(string $variantId): void
    {
        if (collect($this->items)->contains('variant_id', $variantId)) {
            return;
        }

        $variant = Variant::with('product')->find($variantId);

        if ($variant) {
            $this->items[] = $this->lineFor($variant, 1);
        }
    }

    private function stockAt(string $variantId): int
    {
        return (int) DB::table('stocks')
            ->where('location_id', $this->from_location_id)
            ->where('variant_id', $variantId)
            ->value('quantity');
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    private function lineFor(?Variant $variant, int $qty): array
    {
        return [
            'variant_id' => (string) $variant?->getKey(),
            'quantity' => $qty,
            'product_id' => (string) ($variant?->product_id ?? ''),
            'product_name' => $variant?->product?->name_en ?? ($variant?->name_en ?? '—'),
            'product_image' => $this->imageUrl($variant?->product?->image_url),
            'variant_name' => $variant?->name_en ?: ($variant?->product?->name_en ?? '—'),
            'sku' => $variant?->sku,
            'image' => $this->imageUrl($variant?->image_url ?: $variant?->product?->image_url),
        ];
    }

    public function save(): void
    {
        $clientId = auth()->user()->client_id;
        $location = Rule::exists('stock_locations', 'id')->where('client_id', $clientId);

        $this->validate([
            'from_location_id'   => ['required', $location],
            'to_location_id'     => ['required', $location, 'different:from_location_id'],
            'note'               => ['nullable', 'string'],
            'items'              => ['required', 'array', 'min:1'],
            'items.*.variant_id' => ['required', 'uuid', 'exists:variants,id', 'distinct'],
            'items.*.quantity'   => ['required', 'integer', 'min:1'],
        ], [
            'from_location_id.required'   => __('Please select the source stock location.'),
            'from_location_id.exists'     => __('The selected source location does not exist or does not belong to your client.'),
            'to_location_id.required'     => __('Please select the destination stock location.'),
            'to_location_id.exists'       => __('The selected destination location does not exist or does not belong to your client.'),
            'to_location_id.different'    => __('The destination location must be different from the source location.'),
            'items.required'              => __('Please provide at least one stock transfer item.'),
            'items.min'                   => __('At least one stock transfer item is required.'),
            'items.*.variant_id.distinct' => __('Duplicate product variants are not allowed in the same transfer.'),
            'items.*.quantity.required'   => __('The transfer quantity is required for each item.'),
            'items.*.quantity.integer'    => __('The transfer quantity must be a whole number.'),
            'items.*.quantity.min'        => __('The transfer quantity must be at least 1.'),
        ]);

        // block quantities above the live stock at the source location
        $onHand = DB::table('stocks')
            ->where('location_id', $this->from_location_id)
            ->whereIn('variant_id', collect($this->items)->pluck('variant_id'))
            ->pluck('quantity', 'variant_id');

        $tooMuch = false;

        foreach ($this->items as $i => $item) {
            $have = (int) ($onHand[$item['variant_id']] ?? 0);

            if ((int) $item['quantity'] > $have) {
                $this->addError(
                    "items.$i.quantity",
                    $have < 1
                        ? __('No stock of this item at the source location.')
                        : __('Only :qty available at the source location.', ['qty' => $have])
                );
                $tooMuch = true;
            }
        }

        if ($tooMuch) {
            return;
        }

        $lines = collect($this->items)
            ->map(fn($i) => ['variant_id' => $i['variant_id'], 'quantity' => (int) $i['quantity']])
            ->all();

        $isEdit = (bool) $this->editingId;

        try {
            DB::transaction(function () use ($clientId, $lines, $isEdit) {
                if ($isEdit) {
                    $transfer = StockTransfer::lockForUpdate()->findOrFail($this->editingId);

                    if ($transfer->status !== 'pending') {
                        throw new StockException(__('Only pending transfers can be changed.'));
                    }

                    $transfer->update([
                        'from_location_id' => $this->from_location_id,
                        'to_location_id'   => $this->to_location_id,
                        'note'             => $this->note ?: null,
                    ]);

                    $transfer->items()->delete();
                } else {
                    $transfer = StockTransfer::create([
                        'client_id'        => $clientId,
                        'transfer_no'      => CodeGenerator::generate($clientId, 'stock_transfer', 'TRF'),
                        'from_location_id' => $this->from_location_id,
                        'to_location_id'   => $this->to_location_id,
                        'status'           => 'pending',
                        'note'             => $this->note ?: null,
                        'created_by'       => auth()->id(),
                    ]);
                }

                $transfer->items()->createMany($lines);
            });
        } catch (StockException $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());

            return;
        }

        $this->closeModal();
        $this->resetPage();
        $this->dispatch('notify', type: 'success', message: $isEdit ? __('Transfer updated.') : __('Transfer created.'));
    }

    /* ---------------------------------------------------------------
     |  Ship / receive / cancel / delete
     | --------------------------------------------------------------- */

    public function runConfirmed(StockService $stock): void
    {
        $transfer = StockTransfer::findOrFail($this->confirmId);
        $userId = auth()->id();

        try {
            match ($this->confirmAction) {
                'ship'    => $stock->shipTransfer($transfer, $userId),
                'receive' => $stock->receiveTransfer($transfer, $userId),
                'cancel'  => $stock->cancelTransfer($transfer, $userId),
                'delete'  => $this->deleteTransfer($transfer),
            };

            $this->dispatch('notify', type: 'success', message: match ($this->confirmAction) {
                'ship'    => __('Transfer shipped. Stock has left the source location.'),
                'receive' => __('Transfer received. Stock added to the destination.'),
                'cancel'  => __('Transfer cancelled.'),
                'delete'  => __('Transfer deleted.'),
            });
        } catch (StockException $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }

        $this->closeModal();
    }

    private function deleteTransfer(StockTransfer $transfer): void
    {
        if (! in_array($transfer->status, ['pending', 'cancelled'])) {
            throw new StockException(__('Only pending or cancelled transfers can be deleted.'));
        }

        $transfer->delete();
    }

    public function render()
    {
        $transfers = StockTransfer::query()
            ->with(['fromLocation', 'toLocation'])
            ->withCount('items')
            ->when($this->status !== '', fn($q) => $q->where('status', $this->status))
            ->when($this->fromLocation !== '', fn($q) => $q->where('from_location_id', $this->fromLocation))
            ->when($this->toLocation !== '', fn($q) => $q->where('to_location_id', $this->toLocation))
            ->when($this->search !== '', fn($q) => $q->where('transfer_no', 'like', "%{$this->search}%"))
            ->latest()
            ->paginate($this->perPage);

        $counts = StockTransfer::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('livewire.admin.inventory.stock-transfer-list', compact('transfers', 'counts'))
            ->layout('layouts.app');
    }
}
