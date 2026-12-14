<?php

namespace App\Livewire\Admin\Catalog;

use App\Livewire\Concerns\WithAlerts;
use App\Models\Brand;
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

#[Layout('layouts.app')]
#[Title('Product')]
class ProductList extends Component
{
    use WithPagination, WithFileUploads, WithAlerts;

    // ---- Filters ----
    public string $search = '';
    public string $status = '';
    public $clientFilter = '';
    public $categoryFilter = '';
    public int $perPage = 10;

    // ---- Product form ----
    public bool $showForm = false;
    #[Locked]
    public ?string $editingId = null;
    public $client_id = '';
    public $category_id = '';
    public $brand_id = '';
    public $name_en = '';
    public $name_kh = '';
    public $description = '';
    public $base_price = '';
    public bool $is_active = true;
    public $image = null;
    public ?string $existingImage = null;
    public bool $remove_image = false;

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
    public $v_image = null;
    public ?string $v_existingImage = null;
    public bool $v_remove_image = false;

    /* ------------------------------------------------------------------ */
    /*  Scope                                                              */
    /* ------------------------------------------------------------------ */

    /** null = platform user (sees every client). Adjust to your auth setup. */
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
    public function clientOptions()
    {
        return Client::where('is_active', true)->orderBy('name_en')->get(['id', 'name_en', 'name_kh']);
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

    /* ------------------------------------------------------------------ */
    /*  Hooks                                                              */
    /* ------------------------------------------------------------------ */

    public function updated($property): void
    {
        if (in_array($property, ['search', 'status', 'clientFilter', 'categoryFilter', 'perPage'])) {
            $this->resetPage();
        }
    }

    public function updatedClientFilter(): void
    {
        $this->categoryFilter = '';
    }

    public function updatedClientId(): void
    {
        $this->category_id = '';
        $this->brand_id = '';
    }

    /* ------------------------------------------------------------------ */
    /*  Product form                                                       */
    /* ------------------------------------------------------------------ */

    protected function effectiveClientId()
    {
        return $this->scopedClientId ?? $this->client_id;
    }

    protected function rules(): array
    {
        $clientId = $this->effectiveClientId();

        return [
            'client_id' => [$this->scopedClientId ? 'nullable' : 'required', 'exists:clients,id'],
            'category_id' => [
                'nullable',
                Rule::exists('categories', 'id')->where('client_id', $clientId),
            ],
            'brand_id' => [
                'nullable',
                Rule::exists('brands', 'id')->where(
                    fn($q) => $q->whereNull('client_id')->orWhere('client_id', $clientId)
                ),
            ],
            'name_en' => [
                'required',
                'string',
                'max:255',
                Rule::unique('products', 'name_en')
                    ->where('client_id', $clientId)
                    ->ignore($this->editingId),
            ],
            'name_kh' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'is_active' => ['boolean'],
        ];
    }

    protected function messages(): array
    {
        return [
            'client_id.required' => __('Client is required.'),
            'category_id.exists' => __('Selected category does not belong to this client.'),
            'brand_id.exists' => __('Selected brand is invalid for this client.'),
            'name_en.required' => __('English product name is required.'),
            'name_en.unique' => __('This product name already exists for this client.'),
            'base_price.required' => __('Product base price is required.'),
            'image.image' => __('The uploaded file must be an image.'),
            'image.max' => __('Image size cannot exceed 5MB.'),
        ];
    }

    public function create(): void
    {
        $this->resetForm();
        $this->client_id = $this->scopedClientId ?? '';
        $this->showForm = true;
    }

    public function edit(string $id): void
    {
        $p = $this->findManageable($id);

        $this->resetForm();
        $this->editingId = $p->id;
        $this->client_id = $p->client_id;
        $this->category_id = $p->category_id ?? '';
        $this->brand_id = $p->brand_id ?? '';
        $this->name_en = $p->name_en;
        $this->name_kh = $p->name_kh;
        $this->description = $p->description;
        $this->base_price = $p->base_price;
        $this->is_active = (bool) $p->is_active;
        $this->existingImage = $p->image_url
            ? app(ImageUploadService::class)->url($p->image_url)
            : null;

        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function clearImage(): void
    {
        $this->image = null;
        $this->existingImage = null;
        $this->remove_image = $this->editingId !== null;
    }

    public function save(ImageUploadService $img): void
    {
        if ($this->scopedClientId) {
            $this->client_id = $this->scopedClientId;
        }

        $this->validate();

        $data = [
            'client_id' => $this->client_id,
            'category_id' => $this->category_id ?: null,
            'brand_id' => $this->brand_id ?: null,
            'name_en' => $this->name_en,
            'name_kh' => $this->name_kh ?: null,
            'description' => $this->description ?: null,
            'base_price' => $this->base_price,
            'is_active' => $this->is_active,
        ];

        if ($this->editingId) {
            $product = $this->findManageable($this->editingId);
            unset($data['client_id']); // client cannot change after creation

            if ($this->image) {
                $new = $img->upload($this->image, 'products');
                $img->delete($product->image_url);
                $data['image_url'] = $new;
            } elseif ($this->remove_image) {
                $img->delete($product->image_url);
                $data['image_url'] = null;
            }

            $product->update($data);
            $message = __('Product updated successfully.');
        } else {
            if ($this->image) {
                $data['image_url'] = $img->upload($this->image, 'products');
            }

            Product::create(['id' => (string) Str::uuid(), ...$data]);
            $message = __('Product created successfully.');
        }

        $this->closeForm();
        $this->toast('success', $message);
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

    protected function resetForm(): void
    {
        $this->reset([
            'editingId',
            'client_id',
            'category_id',
            'brand_id',
            'name_en',
            'name_kh',
            'description',
            'base_price',
            'image',
            'existingImage',
            'remove_image',
        ]);
        $this->is_active = true;
        $this->resetValidation();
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
        $this->v_is_active = (bool) $v->is_active;
        $this->v_image = null;
        $this->v_remove_image = false;
        $this->v_existingImage = $v->image_url
            ? app(ImageUploadService::class)->url($v->image_url)
            : null;
        $this->showVariantForm = true;
        $this->resetValidation();
    }

    public function clearVariantImage(): void
    {
        $this->v_image = null;
        $this->v_existingImage = null;
        $this->v_remove_image = $this->variantId !== null;
    }

    /**
     * size_id => SKU for every ticked size.
     * When editing, the first entry is the variant being edited.
     */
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

        // isi-tri-26-m (size M) gives the prefix isi-tri-26
        $sku = trim((string) $this->v_sku);
        $suffix = $variant->size ? '-' . Str::slug($variant->size->name_en) : null;
        $hasSuffix = $suffix && Str::endsWith(Str::lower($sku), $suffix);
        $prefix = $hasSuffix ? substr($sku, 0, -strlen($suffix)) : $sku;

        // The edited variant keeps its size if still ticked, else takes the first one.
        $current = $sizes->firstWhere('id', $variant->size_id) ?? $sizes->first();

        if (! $current) {
            return [];
        }

        $currentSku = $sku;

        if ($current->id != $variant->size_id && ($hasSuffix || ! $variant->size)) {
            $currentSku = $make($prefix, $current);
        }

        $preview = [$current->id => $currentSku];

        foreach ($sizes->where('id', '!=', $current->id) as $s) {
            $preview[$s->id] = $make($prefix, $s);
        }

        return $preview;
    }

    /** Typed prefix, or "product name + variant name" when left blank. */
    protected function skuPrefix(): string
    {
        $typed = rtrim(trim((string) $this->v_sku), '-');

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

        $this->validate([
            'v_color_id' => ['nullable', 'exists:colors,id'],
            'v_size_ids.*' => ['exists:sizes,id'],
            // New variant with sizes ticked: this field is only an optional prefix.
            'v_sku' => $autoSku
                ? ['nullable', 'string', 'max:80']
                : ['required', 'string', 'max:100', Rule::unique('variants', 'sku')->ignore($this->variantId)],
            'v_barcode' => ['nullable', 'string', 'max:100', Rule::unique('variants', 'barcode')->ignore($this->variantId)],
            'v_name_en' => ['required', 'string', 'max:255'],
            'v_name_kh' => ['nullable', 'string', 'max:255'],
            'v_price' => ['required', 'numeric', 'min:0'],
            'v_cost_price' => ['nullable', 'numeric', 'min:0'],
            'v_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'v_is_active' => ['boolean'],
        ], [
            'v_image.image' => __('The uploaded file must be an image.'),
            'v_image.max' => __('Image size cannot exceed 5MB.'),
        ], [
            'v_sku' => 'SKU',
            'v_barcode' => 'barcode',
            'v_name_en' => 'English name',
            'v_name_kh' => 'Khmer name',
            'v_price' => 'selling price',
            'v_cost_price' => 'cost price',
            'v_image' => 'image',
        ]);

        // One row per ticked size. When editing, the first row is the edited variant.
        $rows = $this->v_size_ids
            ? collect($this->skuPreview)->map(fn($sku, $sizeId) => ['size_id' => $sizeId, 'sku' => $sku])->values()
            : collect([['size_id' => null, 'sku' => trim($this->v_sku)]]);

        // Same name + color + size on one product is a real duplicate.
        foreach ($rows as $index => $row) {
            // Only the first row can be the variant being edited.
            $ignoreId = $index === 0 ? $this->variantId : null;

            $duplicate = Variant::where('product_id', $this->variantProductId)
                ->whereRaw('lower(name_en) = ?', [Str::lower($this->v_name_en)])
                ->where('color_id', $this->v_color_id ?: null)
                ->where('size_id', $row['size_id'])
                ->when($ignoreId, fn($q, $id) => $q->where('id', '!=', $id))
                ->exists();

            if ($duplicate) {
                $size = $this->sizes->firstWhere('id', $row['size_id'])?->name_en ?? '—';
                $this->addError('v_name_en', __('A variant with this name, color and size (:size) already exists.', ['size' => $size]));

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
            $this->addError('v_sku', __('SKU already used: :skus', ['skus' => $taken->implode(', ')]));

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

        // A barcode identifies one item: the edited variant, or a single new one.
        $barcode = $this->v_barcode ?: null;
        $variant = null;
        $oldImage = null;

        if (! $creating) {
            $variant = Variant::where('product_id', $this->variantProductId)->findOrFail($this->variantId);
            $oldImage = $variant->image_url;
        }

        // Uploaded once and shared by all sizes.
        if ($this->v_image) {
            $data['image_url'] = $img->upload($this->v_image, 'variants');
        } elseif ($this->v_remove_image) {
            $data['image_url'] = null;
        }

        // Sizes added while editing also get the current image.
        $newData = $data + ['image_url' => $oldImage];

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

        if (array_key_exists('image_url', $data)) {
            $this->deleteVariantImage($img, $oldImage);
        }

        $count = $rows->count();
        $imageChanged = $variant && array_key_exists('image_url', $data);

        $this->resetVariantForm();

        $others = $imageChanged ? $this->siblingsWithOtherImage($variant)->count() : 0;

        // SweetAlert shows one popup at a time, so ask instead of showing a toast.
        if ($others > 0) {
            $this->confirm(
                'apply-variant-image',
                $variant->image_url ? __('Use this image for all sizes?') : __('Remove the image from all sizes?'),
                __('Saved. Also change :count other variant(s) of ":name" with the same color?', [
                    'count' => $others,
                    'name' => $variant->name_en,
                ]),
                ['id' => $variant->id],
            );

            return;
        }

        $this->toast('success', trans_choice('{1} Variant saved successfully.|[2,*] :count variants saved successfully.', $count));
    }

    /** Same product, name and color, but showing a different image. */
    protected function siblingsWithOtherImage(Variant $source)
    {
        return Variant::where('product_id', $source->product_id)
            ->where('id', '!=', $source->id)
            ->whereRaw('lower(name_en) = ?', [Str::lower($source->name_en)])
            ->where('color_id', $source->color_id)
            ->where(function ($q) use ($source) {
                if ($source->image_url) {
                    $q->whereNull('image_url')->orWhere('image_url', '!=', $source->image_url);
                } else {
                    $q->whereNotNull('image_url');
                }
            });
    }

    #[On('apply-variant-image')]
    public function applyImageToSiblings(string $id, ImageUploadService $img): void
    {
        $this->findManageable($this->variantProductId);
        $source = Variant::where('product_id', $this->variantProductId)->findOrFail($id);

        $siblings = $this->siblingsWithOtherImage($source)->get();
        $oldPaths = $siblings->pluck('image_url')->filter()->unique();

        Variant::whereIn('id', $siblings->pluck('id'))->update(['image_url' => $source->image_url]);
        $oldPaths->each(fn($path) => $this->deleteVariantImage($img, $path));

        $this->toast('success', __('Image updated on all sizes.'));
    }

    /** Sizes can share one file, so delete it only when nothing uses it. */
    protected function deleteVariantImage(ImageUploadService $img, ?string $path): void
    {
        if ($path && ! Variant::where('image_url', $path)->exists()) {
            $img->delete($path);
        }
    }

    public function toggleVariant(string $id): void
    {
        $v = Variant::where('product_id', $this->variantProductId)->findOrFail($id);
        $v->update(['is_active' => ! $v->is_active]);
    }

    public function confirmDeleteVariant(string $id): void
    {
        $this->findManageable($this->variantProductId);
        $v = Variant::where('product_id', $this->variantProductId)->findOrFail($id);

        $this->confirm(
            'delete-variant',
            __('Delete this variant?'),
            $v->sku,
            ['id' => $v->id],
            danger: true,
        );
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
            'v_remove_image',
        ]);
        $this->showVariantForm = false;
        $this->v_is_active = true;
        $this->resetValidation();
    }

    /* ------------------------------------------------------------------ */
    /*  Render                                                             */
    /* ------------------------------------------------------------------ */

    public function render()
    {
        $isPlatform = ! $this->scopedClientId;
        $isGrouped = $isPlatform && $this->clientFilter === '';

        $stats = [
            'total' => $this->scoped()->count(),
            'active' => $this->scoped()->where('is_active', true)->count(),
            'inactive' => $this->scoped()->where('is_active', false)->count(),
            'variants' => Variant::whereIn('product_id', $this->scoped()->select('id'))->count(),
        ];

        $products = $this->scoped()
            ->with(['client', 'category', 'brand'])
            ->withCount('variants')
            ->when($this->clientFilter !== '' && $isPlatform, fn($q) => $q->where('client_id', $this->clientFilter))
            ->when($this->categoryFilter !== '', fn($q) => $q->where('category_id', $this->categoryFilter))
            ->when($this->status !== '', fn($q) => $q->where('is_active', $this->status === '1'))
            ->when($this->search !== '', function ($q) {
                $q->where(function ($q) {
                    $q->where('name_en', 'ilike', "%{$this->search}%")
                        ->orWhere('name_kh', 'ilike', "%{$this->search}%");
                });
            })
            ->when($isGrouped, fn($q) => $q->orderBy('client_id'))
            ->orderBy('name_en')
            ->paginate($this->perPage);

        $formClientId = $this->effectiveClientId();

        return view('livewire.admin.catalog.product-list', [
            'products' => $products,
            'groups' => $products->getCollection()->groupBy('client_id'),
            'isGrouped' => $isGrouped,
            'stats' => $stats,
            'filterCategories' => Category::query()
                ->when(
                    $this->scopedClientId ?? ($this->clientFilter !== '' ? $this->clientFilter : null),
                    fn($q, $id) => $q->where('client_id', $id)
                )
                ->orderBy('name_en')->get(['id', 'name_en']),
            'formCategories' => $formClientId
                ? Category::where('client_id', $formClientId)->orderBy('name_en')->get(['id', 'name_en'])
                : collect(),
            'formBrands' => $formClientId
                ? Brand::where(fn($q) => $q->whereNull('client_id')->orWhere('client_id', $formClientId))
                ->orderBy('name_en')->get(['id', 'name_en'])
                : collect(),
            'variants' => $this->variantProductId
                ? Variant::with(['color', 'size'])->where('product_id', $this->variantProductId)->latest()->get()
                : collect(),
            'variantProduct' => $this->variantProductId ? Product::find($this->variantProductId) : null,
        ]);
    }
}
