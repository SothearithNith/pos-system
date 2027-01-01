<?php

namespace App\Livewire\Admin\Catalog;

use App\Livewire\Concerns\BuildsVariants;
use App\Livewire\Concerns\ManagesSerialNumbers;
use App\Livewire\Concerns\WithAlerts;
use App\Models\Category;
use App\Models\Client;
use App\Models\Color;
use App\Models\Product;
use App\Models\SerialNumber;
use App\Models\Size;
use App\Models\Stock;
use App\Models\Unit;
use App\Models\Variant;
use App\Services\ImageUploadService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Illuminate\Validation\ValidationException;

#[Layout('layouts.app')]
#[Title('Product')]
class ProductList extends Component
{
    use WithPagination, WithFileUploads, WithAlerts, ManagesSerialNumbers, BuildsVariants;

    // ---- Filters ----
    public string $search = '';
    public string $status = '';
    public string $typeFilter = '';
    public string $stockFilter = ''; // '' | 'low' | 'out'
    public $clientFilter = '';
    public $categoryFilter = '';
    public int $perPage = 10;
    public array $selected = [];
    public string $display = 'table'; // 'table' | 'grid'
    public string $sort = 'created_at';
    public string $dir = 'desc';

    public function sortBy(string $column): void
    {
        abort_unless(
            in_array($column, ['name_en', 'base_price', 'created_at'], true),
            404
        );

        $this->dir = $this->sort === $column && $this->dir === 'asc'
            ? 'desc'
            : 'asc';

        $this->sort = $column;
        $this->resetPage();
    }

    /** The summary tiles: one tap shows exactly that set. */
    public function quickFilter(string $key): void
    {
        $this->status = ['active' => '1', 'inactive' => '0'][$key] ?? '';
        $this->stockFilter = in_array($key, ['low', 'out']) ? $key : '';
        $this->selected = [];
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'status', 'stockFilter', 'typeFilter', 'categoryFilter', 'clientFilter', 'selected']);
        $this->resetPage();
    }

    public function toggleSelectPage(array $ids): void
    {
        $this->selected = array_diff($ids, $this->selected)
            ? array_values(array_unique([...$this->selected, ...$ids]))
            : array_values(array_diff($this->selected, $ids));
    }

    public function setSelectedStatus(bool $active): void
    {
        // One by one, so each change is written to the activity log.
        $this->scoped()->whereIn('id', $this->selected)->get()->each->update(['is_active' => $active]);
        $this->selected = [];
        $this->toast('success', __('Product status updated successfully.'));
    }

    // ---- Variants modal ----
    #[Locked]
    public ?string $variantProductId = null;
    public bool $showVariantForm = false;
    #[Locked]
    public ?string $variantId = null;
    public $v_color_id = '';
    public array $v_size_ids = [];
    public $v_sku = '';
    public $v_barcode = '';
    public $v_name_en = '';
    public $v_name_kh = '';
    public $v_price = '';
    public $v_cost_price = '';
    public bool $v_is_active = true;

    // ---- Variant image (File or URL) ----
    public string $v_imageMode = 'upload'; // 'upload' | 'url'
    public $v_image = null;
    public ?string $v_existingImage = null;
    public string $v_image_link = '';
    public bool $v_remove_image = false;
    public bool $v_imageForColor = true; // copy a changed photo to the other sizes

    /** One upload per color group in the versions pop-up, keyed by color id (0 = no color). */
    public array $colorPhotos = [];
    public array $colorLinks = [];

    // ---- Quick add: every color x size becomes one variant ----
    public array $q_color_ids = [];
    public array $q_size_ids = [];
    public $q_price = '';
    public $q_cost = '';

    public function mount(): void
    {
        // After saving, the product form sends us here to show that product.
        $id = request()->query('focus');

        if (is_string($id) && Str::isUuid($id)) {
            $this->search = $this->findManageable($id)->name_en;
        }
    }

    #[Computed]
    public function scopedClientId(): ?int
    {
        $id = auth()->user()?->client_id;

        return $id ? (int) $id : null;
    }

    #[Computed]
    public function filterClients()
    {
        return Client::orderBy('name_en')->get(['id', 'name_en', 'name_kh']);
    }

    #[Computed]
    public function colors()
    {
        $clientId = $this->variantClientId();

        return Color::where(fn($q) => $q->whereNull('client_id')->orWhere('client_id', $clientId))
            ->orderBy('name_en')->get(['id', 'name_en', 'code']);
    }

    #[Computed]
    public function sizes()
    {
        $clientId = $this->variantClientId();

        return Size::where(fn($q) => $q->whereNull('client_id')->orWhere('client_id', $clientId))
            ->orderBy('name_en')->get(['id', 'name_en']);
    }

    protected function variantClientId(): ?int
    {
        return $this->variantProductId
            ? (int) $this->findManageable($this->variantProductId)->client_id
            : null;
    }

    /** Variants with stock or serial history must not be deleted. */
    protected function hasHistory($variantIds): bool
    {
        return Stock::whereIn('variant_id', $variantIds)->where('quantity', '>', 0)->exists()
            || SerialNumber::whereIn('variant_id', $variantIds)->exists();
    }

    /** Narrow a product query to "low" or "out of" stock. */
    protected function whereStock($query, string $level)
    {
        $stocks = $level === 'low'
            ? Stock::where('min_quantity', '>', 0)->whereColumn('quantity', '<=', 'min_quantity')
            : Stock::where('quantity', '>', 0);

        $productIds = Variant::whereIn('id', $stocks->select('variant_id'))->select('product_id');

        $query->where('type', 0);

        return $level === 'low' ? $query->whereIn('id', $productIds) : $query->whereNotIn('id', $productIds);
    }

    protected function scoped()
    {
        return Product::query()
            ->when($this->scopedClientId, fn($q, $id) => $q->where('client_id', $id));
    }

    protected function findManageable(string $id): Product
    {
        return $this->scoped()->findOrFail($id);
    }

    public function updated($property): void
    {
        if (in_array($property, ['search', 'status', 'stockFilter', 'typeFilter', 'clientFilter', 'categoryFilter', 'perPage'])) {
            $this->resetPage();
            $this->selected = []; // never act on rows that are no longer visible
        }
    }

    public function updatedVSizeIds(): void
    {
        $this->v_size_ids = array_values(array_filter($this->v_size_ids));
    }

    public function updatedClientFilter(): void
    {
        $this->categoryFilter = '';
    }

    public function toggleStatus(string $id): void
    {
        $p = $this->findManageable($id);
        $p->update(['is_active' => ! $p->is_active]);

        $this->toast('success', __('Product status updated successfully.'));
    }

    public function confirmDelete(string $id): void
    {
        $p = $this->findManageable($id);

        $this->confirm(
            'delete-product',
            __('Delete this product?'),
            __(':name and all its variants will be deleted. This action cannot be undone.', ['name' => $p->name_en]),
            ['id' => $p->id],
            danger: true,
        );
    }

    #[On('delete-product')]
    public function delete(string $id, ImageUploadService $img): void
    {
        $p = $this->findManageable($id);
        if ($this->hasHistory(Variant::where('product_id', $p->id)->pluck('id'))) {
            $this->toast('error', __('This product has stock or serial numbers. Set it to Inactive instead.'));

            return;
        }

        $paths = Variant::where('product_id', $p->id)->pluck('image_url')->filter()->unique();
        $productImage = $p->image_url;

        $p->delete();

        $paths->each(fn($path) => $img->delete($path));
        $img->delete($productImage);

        $this->toast('success', __('Product deleted successfully.'));
    }

    /* ------------------------------------------------------------------ */
    /*  Variants                                                           */
    /* ------------------------------------------------------------------ */

    public function openVariants(string $productId): void
    {
        $this->variantProductId = $this->findManageable($productId)->id;
        $this->closeSerials();
        $this->resetVariantForm();
    }

    /** Buttons in the product list: select the product, then run the action. */
    public function variantAction(string $productId, string $action, string $variantId = ''): void
    {
        if ($action === 'toggle') {
            $v = Variant::where('product_id', $this->findManageable($productId)->id)->findOrFail($variantId);
            $v->update(['is_active' => ! $v->is_active]);

            return;
        }

        $this->openVariants($productId);

        match ($action) {
            'add' => $this->newVariant(),
            'edit' => $this->editVariant($variantId),
            'serials' => $this->openSerials($variantId),
            'delete' => $this->confirmDeleteVariant($variantId),
            default => abort(404),
        };
    }

    public function newVariant(): void
    {
        $this->resetVariantForm();
        $this->reset(['q_color_ids', 'q_size_ids', 'q_cost']);
        $this->q_price = $this->findManageable($this->variantProductId)->base_price;
        $this->showVariantForm = true;
    }

    /** The color + size pairs that do not exist yet. */
    public function quickRows(): array
    {
        $colors = $this->q_color_ids ? $this->colors->whereIn('id', $this->q_color_ids)->values()->all() : [null];
        $sizes = $this->q_size_ids ? $this->sizes->whereIn('id', $this->q_size_ids)->values()->all() : [null];

        $existing = Variant::where('product_id', $this->variantProductId)
            ->get(['color_id', 'size_id'])
            ->map(fn($v) => $v->color_id . ':' . $v->size_id)
            ->all();

        $rows = [];
        foreach ($colors as $color) {
            foreach ($sizes as $size) {
                if (! in_array($color?->id . ':' . $size?->id, $existing)) {
                    $rows[] = ['color' => $color, 'size' => $size];
                }
            }
        }

        return $rows;
    }

    public function createVariants(): void
    {
        $product = $this->findManageable($this->variantProductId);

        $this->validate([
            'q_price' => ['required', 'numeric', 'min:0'],
            'q_cost' => ['nullable', 'numeric', 'min:0'],
        ], [
            'q_price.required' => __('Enter the selling price.'),
        ]);

        $rows = $this->quickRows();

        if (! $rows) {
            $this->toast('error', __('These variants already exist. Choose another color or size.'));

            return;
        }

        DB::transaction(function () use ($rows, $product) {
            foreach ($rows as $row) {
                $sibling = Variant::where('product_id', $product->id)
                    ->where('color_id', $row['color']?->id)
                    ->where(fn($q) => $q->whereNotNull('image_url')->orWhereNotNull('image_link'))
                    ->first();

                Variant::create([
                    'image_url' => $sibling?->image_url,
                    'image_link' => $sibling?->image_link,
                    'id' => (string) Str::uuid(),
                    'product_id' => $product->id,
                    'color_id' => $row['color']?->id,
                    'size_id' => $row['size']?->id,
                    'sku' => $this->uniqueSku([$product->name_en, $row['color']?->name_en, $row['size']?->name_en]),
                    'name_en' => $product->name_en,
                    'name_kh' => $product->name_kh,
                    'price' => $this->q_price,
                    'cost_price' => $this->q_cost ?: 0,
                    'is_active' => true,
                ]);
            }
        });

        $this->resetVariantForm();
        $this->toast('success', __(':count variant(s) created.', ['count' => count($rows)]));
    }

    public function closeVariants(): void
    {
        $this->variantProductId = null;
        $this->closeSerials();
        $this->resetVariantForm();
    }

    public function editVariant(string $id): void
    {
        $v = Variant::where('product_id', $this->variantProductId)->findOrFail($id);

        $this->variantId = $v->id;
        $this->v_color_id = $v->color_id ?? '';
        $this->v_size_ids = $v->size_id ? [(string) $v->size_id] : [];
        $this->v_sku = $v->sku;
        $this->v_barcode = $v->barcode;
        $this->v_name_en = $v->name_en;
        $this->v_name_kh = $v->name_kh;
        $this->v_price = $v->price;
        $this->v_cost_price = $v->cost_price;
        $this->v_is_active = (bool)$v->is_active;
        $this->v_image = null;
        $this->v_remove_image = false;
        $this->v_existingImage = $v->image_url
            ? app(ImageUploadService::class)->url($v->image_url)
            : null;
        $this->v_image_link = (string) ($v->image_link ?? '');
        $this->v_imageMode = (!$v->image_url && $v->image_link) ? 'url' : 'upload';
        $this->showVariantForm = true;
        $this->resetValidation();
    }

    public function clearVariantImage(): void
    {
        $this->v_image = null;
        $this->v_existingImage = null;
        $this->v_image_link = '';
        $this->v_remove_image = $this->variantId !== null;
    }

    #[Computed]
    public function skuPreview(): array
    {
        if (! $this->v_size_ids) {
            return [];
        }

        $sizes = $this->sizes->whereIn('id', $this->v_size_ids);
        $make = fn(string $prefix, $size) => ltrim($prefix . '-' . Str::slug($size->name_en), '-');

        if (! $this->variantId) {
            $prefix = $this->skuPrefix();

            return $sizes->mapWithKeys(fn($s) => [$s->id => $make($prefix, $s)])->all();
        }

        $variant = Variant::with('size')
            ->where('product_id', $this->variantProductId)
            ->findOrFail($this->variantId);

        $sku = trim((string) $this->v_sku);
        $suffix = $variant->size ? '-' . Str::slug($variant->size->name_en) : null;
        $hasSuffix = $suffix && Str::endsWith(Str::lower($sku), $suffix);
        $prefix = $hasSuffix ? substr($sku, 0, -strlen($suffix)) : $sku;

        $current = $sizes->firstWhere('id', $variant->size_id) ?? $sizes->first();
        if (! $current) {
            return [];
        }

        $currentSku = $sku;
        if ($current->id != $variant->size_id && ($hasSuffix || !$variant->size)) {
            $currentSku = $make($prefix, $current);
        }

        $preview = [$current->id => $currentSku];
        foreach ($sizes->where('id', '!=', $current->id) as $s) {
            $preview[$s->id] = $make($prefix, $s);
        }

        return $preview;
    }

    protected function skuPrefix(): string
    {
        $typed = rtrim(trim((string)$this->v_sku), '-');
        if ($typed !== '') {
            return Str::lower($typed);
        }

        $product = $this->findManageable($this->variantProductId);

        return Str::slug($product->name_en . ' ' . $this->v_name_en);
    }

    public function saveVariant(ImageUploadService $img): void
    {
        $product = $this->findManageable($this->variantProductId);

        if (trim((string) $this->v_name_en) === '') {
            $this->v_name_en = $product->name_en;
        }
        if (trim((string) $this->v_sku) === '') {
            $this->v_sku = $this->uniqueSku([$product->name_en, $this->colors->firstWhere('id', $this->v_color_id)?->name_en]);
        }

        $creating = ! $this->variantId;
        $autoSku = $creating && count($this->v_size_ids) > 0;

        try {
            $this->validate([
                'v_color_id' => ['nullable', 'exists:colors,id'],
                'v_size_ids.*' => ['exists:sizes,id'],
                'v_sku' => $autoSku
                    ? ['nullable', 'string', 'max:80']
                    : ['required', 'string', 'max:100', Rule::unique('variants', 'sku')->ignore($this->variantId)],
                'v_barcode' => ['nullable', 'string', 'max:100', Rule::unique('variants', 'barcode')->ignore($this->variantId)],
                'v_name_en' => ['required', 'string', 'max:255'],
                'v_name_kh' => ['nullable', 'string', 'max:255'],
                'v_price' => ['required', 'numeric', 'min:0'],
                'v_cost_price' => ['nullable', 'numeric', 'min:0'],
                'v_imageMode' => ['required', Rule::in(['upload', 'url'])],
                'v_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
                'v_image_link' => ['nullable', 'url', 'max:2048'],
                'v_is_active' => ['boolean'],
            ]);
        } catch (ValidationException $e) {
            $this->toast('error', $e->validator->errors()->first());
            throw $e;
        }

        $rows = $this->v_size_ids
            ? collect($this->skuPreview)->map(fn($sku, $sizeId) => ['size_id' => $sizeId, 'sku' => $sku])->values()
            : collect([['size_id' => null, 'sku' => trim($this->v_sku)]]);

        foreach ($rows as $index => $row) {
            $ignoreId = $index === 0 ? $this->variantId : null;

            $duplicate = Variant::where('product_id', $this->variantProductId)
                ->whereRaw('lower(name_en) = ?', [Str::lower($this->v_name_en)])
                ->where('color_id', $this->v_color_id ?: null)
                ->where('size_id', $row['size_id'])
                ->when($ignoreId, fn($q, $id) => $q->where('id', '!=', $id))
                ->exists();

            if ($duplicate) {
                $size = $this->sizes->firstWhere('id', $row['size_id'])?->name_en ?? '—';
                $msg = __('A variant with this name, color and size (:size) already exists.', ['size' => $size]);
                $this->addError('v_name_en', $msg);
                $this->toast('error', $msg);

                return;
            }
        }

        $skus = $rows->pluck('sku')->map(fn($s) => Str::lower($s));

        $taken = Variant::whereIn(DB::raw('lower(sku)'), $skus->all())
            ->when($this->variantId, fn($q, $id) => $q->where('id', '!=', $id))
            ->pluck('sku')
            ->merge($skus->duplicates())
            ->unique();

        if ($taken->isNotEmpty()) {
            $msg = __('SKU already used: :skus', ['skus' => $taken->implode(', ')]);
            $this->addError('v_sku', $msg);
            $this->toast('error', $msg);

            return;
        }

        $data = [
            'product_id' => $this->variantProductId,
            'color_id' => $this->v_color_id ?: null,
            'name_en' => $this->v_name_en,
            'name_kh' => $this->v_name_kh ?: null,
            'price' => $this->v_price,
            'cost_price' => $this->v_cost_price ?: 0,
            'is_active' => $this->v_is_active,
        ];

        $barcode = $this->v_barcode ?: null;
        $variant = null;
        $oldImage = null;

        try {
            if (! $creating) {
                $variant = Variant::where('product_id', $this->variantProductId)->findOrFail($this->variantId);
                $oldImage = $variant->image_url;
            }

            if ($this->v_imageMode === 'url') {
                $data['image_link'] = trim($this->v_image_link) ?: null;
                $data['image_url'] = null;
            } else {
                $data['image_link'] = null;
                if ($this->v_image) {
                    $data['image_url'] = $img->upload($this->v_image, 'variants');
                } elseif ($this->v_remove_image) {
                    $data['image_url'] = null;
                }
            }

            $newData = $data + [
                'image_url' => $oldImage,
                'image_link' => $variant?->image_link,
            ];

            DB::transaction(function () use ($rows, $data, $newData, $barcode, $variant) {
                foreach ($rows as $index => $row) {
                    if ($variant && $index === 0) {
                        $variant->update([...$data, ...$row, 'barcode' => $barcode]);
                        continue;
                    }

                    Variant::create([
                        'id' => (string) Str::uuid(),
                        ...$newData,
                        ...$row,
                        'barcode' => ! $variant && $rows->count() === 1 ? $barcode : null,
                    ]);
                }
            });

            $photoChanged = $this->v_image || $this->v_remove_image
                || ($this->v_imageMode === 'url' && $variant && $this->v_image_link !== '' && $variant->wasChanged('image_link'));

            if ($this->v_imageForColor && $variant && $photoChanged) {
                $fresh = $variant->fresh();
                $this->applyColorImage($img, $fresh->color_id, $fresh->image_url, $fresh->image_link);
            }

            if (array_key_exists('image_url', $data) && $oldImage !== $data['image_url']) {
                $this->deleteVariantImage($img, $oldImage);
            }
        } catch (\Throwable $e) {
            report($e);

            $this->toast(
                'error',
                app()->isLocal()
                    ? __('System error: :msg', ['msg' => $e->getMessage()])
                    : __('Failed to save variant. Please try again.')
            );

            return;
        }

        $count = $rows->count();
        $this->resetVariantForm();
        $this->toast('success', trans_choice('{1} Variant saved successfully.|[2,*] :count variants saved successfully.', $count));
    }


    protected function deleteVariantImage(ImageUploadService $img, ?string $path): void
    {
        if ($path && ! Variant::where('image_url', $path)->exists()) {
            $img->delete($path);
        }
    }

    public function updatedColorPhotos($file, $key): void
    {
        $product = $this->findManageable($this->variantProductId);

        try {
            $this->validate(["colorPhotos.$key" => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']]);
        } catch (ValidationException $e) {
            $this->toast('error', $e->validator->errors()->first());
            $this->colorPhotos = [];

            return;
        }

        $img = app(ImageUploadService::class);
        $colorId = (int) $key ?: null;

        if (Variant::where('product_id', $product->id)->where('color_id', $colorId)->exists()) {
            $this->applyColorImage($img, $colorId, $img->upload($file, 'variants'), null);
            $this->toast('success', __('Photo saved for all sizes of this color.'));
        }

        $this->colorPhotos = [];
    }

    public function saveColorLink(int $colorId): void
    {
        $this->findManageable($this->variantProductId);

        try {
            $this->validate(["colorLinks.$colorId" => ['required', 'url:http,https', 'max:2048']], [
                "colorLinks.$colorId.*" => __('Please enter a valid image URL.'),
            ]);
        } catch (ValidationException $e) {
            $this->toast('error', $e->validator->errors()->first());

            return;
        }

        $this->applyColorImage(app(ImageUploadService::class), $colorId ?: null, null, trim($this->colorLinks[$colorId]));
        unset($this->colorLinks[$colorId]);
        $this->toast('success', __('Photo saved for all sizes of this color.'));
    }

    /** Give every size of one color the same photo, then remove files nothing uses. */
    protected function applyColorImage(ImageUploadService $img, $colorId, ?string $path, ?string $link): void
    {
        $variants = Variant::where('product_id', $this->variantProductId)->where('color_id', $colorId)->get();
        $old = $variants->pluck('image_url')->filter()->unique();

        $variants->each->update(['image_url' => $path, 'image_link' => $link]);
        $old->reject(fn($p) => $p === $path)->each(fn($p) => $this->deleteVariantImage($img, $p));
    }

    public function toggleVariant(string $id): void
    {
        $v = Variant::where('product_id', $this->variantProductId)->findOrFail($id);
        $v->update(['is_active' => !$v->is_active]);
    }

    public function confirmDeleteVariant(string $id): void
    {
        $this->findManageable($this->variantProductId);
        $v = Variant::where('product_id', $this->variantProductId)->findOrFail($id);

        $this->confirm('delete-variant', __('Delete this variant?'), $v->sku, ['id' => $v->id], danger: true);
    }

    #[On('delete-variant')]
    public function deleteVariant(string $id, ImageUploadService $img): void
    {
        $this->findManageable($this->variantProductId);
        $variant = Variant::where('product_id', $this->variantProductId)->findOrFail($id);
        if ($this->hasHistory([$variant->id])) {
            $this->toast('error', __('This variant has stock or serial numbers. Set it to Inactive instead.'));

            return;
        }

        $path = $variant->image_url;
        $variant->delete();
        $this->deleteVariantImage($img, $path);

        if ($this->variantId === $id) {
            $this->resetVariantForm();
        }

        $this->toast('success', __('Variant deleted successfully.'));
    }

    public function resetVariantForm(): void
    {
        $this->reset([
            'variantId',
            'v_color_id',
            'v_size_ids',
            'v_sku',
            'v_barcode',
            'v_name_en',
            'v_name_kh',
            'v_price',
            'v_cost_price',
            'v_image',
            'v_existingImage',
            'v_image_link',
            'v_remove_image',
            'v_imageForColor',
            'colorPhotos',
            'colorLinks',
        ]);
        $this->v_imageMode = 'upload';
        $this->showVariantForm = false;
        $this->v_is_active = true;
        $this->resetValidation();
    }


public function render()
{
    $isPlatform = !$this->scopedClientId;
    $isGrouped = $isPlatform && $this->clientFilter === '';

    $focusId = $this->scopedClientId
        ?? ($this->clientFilter !== '' ? (int) $this->clientFilter : null);

    $base = fn () => $this->scoped()
        ->when($focusId, fn ($q, $id) => $q->where('client_id', $id));

    $stats = [
        'total' => $base()->count(),
        'active' => $base()->where('is_active', true)->count(),
        'inactive' => $base()->where('is_active', false)->count(),
        'variants' => Variant::whereIn('product_id', $base()->select('id'))->count(),
        'low' => $this->whereStock($base(), 'low')->count(),
        'out' => $this->whereStock($base(), 'out')->count(),
    ];

    $focusClient = $focusId
        ? Client::with('plan')->find($focusId)
        : null;

    $products = $this->scoped()
        ->with(['client', 'category', 'brand'])
        ->withCount(['variants', 'comboItems'])
        ->when(
            $this->clientFilter !== '' && $isPlatform,
            fn ($q) => $q->where('client_id', $this->clientFilter)
        )
        ->when(
            $this->categoryFilter !== '',
            fn ($q) => $q->where('category_id', $this->categoryFilter)
        )
        ->when(
            $this->typeFilter !== '',
            fn ($q) => $q->where('type', (int) $this->typeFilter)
        )
        ->when(
            $this->status !== '',
            fn ($q) => $q->where('is_active', $this->status === '1')
        )
        ->when(
            $this->stockFilter !== '',
            fn ($q) => $this->whereStock($q, $this->stockFilter)
        )
        ->when($this->search !== '', function ($q) {
            $q->where(fn ($q) => $q
                ->where('name_en', 'ilike', "%{$this->search}%")
                ->orWhere('name_kh', 'ilike', "%{$this->search}%")
                ->orWhereHas('variants', fn ($v) => $v
                    ->where('sku', 'ilike', "%{$this->search}%")
                    ->orWhere('barcode', 'ilike', "%{$this->search}%")));
        })
        ->when($isGrouped, fn ($q) => $q->orderBy('client_id'))
        ->orderBy(
            in_array($this->sort, ['name_en', 'base_price', 'created_at'], true)
                ? $this->sort
                : 'created_at',
            $this->dir === 'desc' ? 'desc' : 'asc'
        )
        ->paginate($this->perPage);

    // Variants of products on the current page.
    $variants = Variant::with(['color', 'size'])
        ->whereIn('product_id', $products->pluck('id'))
        ->orderBy('color_id')
        ->orderBy('size_id')
        ->orderBy('name_en')
        ->get();

    $variantStocks = Stock::whereIn('variant_id', $variants->pluck('id'))->get();

    $serialCounts = SerialNumber::whereIn('variant_id', $variants->pluck('id'))
        ->whereIn('status', SerialNumber::ON_HAND)
        ->get(['variant_id'])
        ->countBy('variant_id');

    // Category visibility: Global categories + selected client's categories.
    $categoryClientScope = fn ($q) => $q->when(
        $focusId,
        fn ($q, $id) => $q->where(fn ($q) => $q
            ->whereNull('client_id')
            ->orWhere('client_id', $id))
    );

    // Product visibility: Only selected client's products when a client is selected.
    $productClientScope = fn ($q) => $q->when(
        $focusId,
        fn ($q, $id) => $q->where('client_id', $id)
    );

    // Main categories and their subcategories.
    $filterCategories = Category::query()
        ->where($categoryClientScope)
        ->whereNull('parent_id')
        ->where(function ($q) use ($productClientScope, $categoryClientScope) {
            $q->whereHas('products', $productClientScope)
                ->orWhereHas('children', function ($child) use ($productClientScope, $categoryClientScope) {
                    $categoryClientScope($child);
                    $child->whereHas('products', $productClientScope);
                });
        })
        ->with(['children' => function ($q) use ($productClientScope, $categoryClientScope) {
            $categoryClientScope($q);

            $q->whereHas('products', $productClientScope)
                ->orderBy('name_en');
        }])
        ->orderBy('name_en')
        ->get()
        ->flatMap(fn ($category) => collect([
            [
                'id' => $category->id,
                'name_en' => db_translation($category, 'name'),
            ],
        ])->merge(
            $category->children->map(fn ($child) => [
                'id' => $child->id,
                'name_en' => '　↳ ' . db_translation($child, 'name'),
            ])
        ))
        ->values()
        ->all();

    return view('livewire.admin.catalog.product-list', [
        ...$this->serialViewData(),

        'variantsByProduct' => $variants->groupBy('product_id'),
        'units' => Unit::whereIn('id', $products->pluck('unit_id')->filter())
            ->get()
            ->keyBy('id'),
        'variantStocks' => $variantStocks->groupBy('variant_id'),
        'locationNames' => $this->locationNames($variantStocks->pluck('location_id')),
        'serialCounts' => $serialCounts,

        'products' => $products,
        'groups' => $products->getCollection()->groupBy('client_id'),
        'isGrouped' => $isGrouped,

        'stats' => $stats,
        'focusClient' => $focusClient,
        'maxProducts' => $focusClient?->maxProducts(),

        'clientUsage' => Client::with('plan')
            ->withCount('products')
            ->whereIn('id', $products->pluck('client_id')->unique())
            ->get()
            ->keyBy('id'),

        'filterCategories' => $filterCategories,
    ]);
}

}
