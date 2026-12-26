<?php

namespace App\Livewire\Admin\Catalog;

use App\Livewire\Concerns\WithAlerts;
use App\Models\Category;
use App\Models\Client;
use App\Models\Color;
use App\Models\Product;
use App\Models\Size;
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
    use WithPagination, WithFileUploads, WithAlerts;

    // ---- Filters ----
    public string $search = '';
    public string $status = '';
    public string $typeFilter = '';
    public $clientFilter = '';
    public $categoryFilter = '';
    public int $perPage = 10;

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
        return Color::orderBy('name_en')->get(['id', 'name_en', 'code']);
    }

    #[Computed]
    public function sizes()
    {
        return Size::orderBy('name_en')->get(['id', 'name_en']);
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
        if (in_array($property, ['search', 'status', 'typeFilter', 'clientFilter', 'categoryFilter', 'perPage'])) {
            $this->resetPage();
        }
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
        $this->resetVariantForm();
    }

    public function newVariant(): void
    {
        $this->resetVariantForm();
        $this->showVariantForm = true;
    }

    public function closeVariants(): void
    {
        $this->variantProductId = null;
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
        $this->findManageable($this->variantProductId);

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

        $stats = [
            'total' => $this->scoped()->count(),
            'active' => $this->scoped()->where('is_active', true)->count(),
            'inactive' => $this->scoped()->where('is_active', false)->count(),
            'variants' => Variant::whereIn('product_id', $this->scoped()->select('id'))->count(),
        ];

        $products = $this->scoped()
            ->with(['client', 'category', 'brand'])
            ->withCount(['variants', 'comboItems'])
            ->when($this->clientFilter !== '' && $isPlatform, fn($q) => $q->where('client_id', $this->clientFilter))
            ->when($this->categoryFilter !== '', fn($q) => $q->where('category_id', $this->categoryFilter))
            ->when($this->typeFilter !== '', fn($q) => $q->where('type', (int)$this->typeFilter))
            ->when($this->status !== '', fn($q) => $q->where('is_active', $this->status === '1'))
            ->when($this->search !== '', function ($q) {
                $q->where(fn($q) => $q
                    ->where('name_en', 'ilike', "%{$this->search}%")
                    ->orWhere('name_kh', 'ilike', "%{$this->search}%"));
            })
            ->when($isGrouped, fn($q) => $q->orderBy('client_id'))
            ->orderBy('name_en')
            ->paginate($this->perPage);

        return view('livewire.admin.catalog.product-list', [
            'products' => $products,
            'groups' => $products->getCollection()->groupBy('client_id'),
            'isGrouped' => $isGrouped,
            'stats' => $stats,
            'filterCategories' => Category::query()
                ->whereHas('products', fn($q) => $q->when(
                    $this->scopedClientId ?? ($this->clientFilter !== '' ? (int) $this->clientFilter : null),
                    fn($q, $id) => $q->where('client_id', $id)
                ))
                ->orderBy('name_en')
                ->get(['id', 'name_en']),
            'variants' => $this->variantProductId
                ? Variant::with(['color', 'size'])->where('product_id', $this->variantProductId)->latest()->get()
                : collect(),
            'variantProduct' => $this->variantProductId ? Product::find($this->variantProductId) : null,
        ]);
    }
}
