<?php

namespace App\Livewire\Admin\Catalog;

use App\Livewire\Concerns\WithAlerts;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Client;
use App\Models\Product;
use App\Models\ProductComboItem;
use App\Models\Variant;
use App\Services\ImageUploadService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Validation\ValidationException;


#[Layout('layouts.app')]
#[Title('Product')]
class ProductFormPage extends Component
{
    use WithFileUploads, WithAlerts;

    #[Locked]
    public ?string $editingId = null;

    public $client_id = '';
    public $category_id = '';
    public $brand_id = '';
    public int $type = 0; // 0 = standard, 1 = service, 2 = combo
    public string $name_en = '';
    public string $name_kh = '';
    public string $description = '';
    public $base_price = '';
    public bool $is_active = true;

    // ---- Image (File Upload or URL) ----
    public string $imageMode = 'upload'; // 'upload' | 'url'
    public $image = null;
    public ?string $existingImage = null;
    public string $image_link = '';
    public bool $remove_image = false;

    // ---- Combo builder ----
    public string $variantSearch = '';
    public array $comboItems = [];

    public function mount(?string $product = null): void
    {
        $this->client_id = $this->scopedClientId ?? '';

        if (! $product) {
            return;
        }

        $p = Product::query()
            ->when($this->scopedClientId, fn($q, $id) => $q->where('client_id', $id))
            ->with('comboItems.variant.product')
            ->findOrFail($product);

        $this->editingId = $p->id;
        $this->client_id = $p->client_id;
        $this->category_id = $p->category_id ?? '';
        $this->brand_id = $p->brand_id ?? '';
        $this->type = (int)$p->type;
        $this->name_en = $p->name_en;
        $this->name_kh = (string)$p->name_kh;
        $this->description = (string)$p->description;
        $this->base_price = $p->base_price;
        $this->is_active = (bool)$p->is_active;

        $this->existingImage = $p->image_url ? app(ImageUploadService::class)->url($p->image_url) : null;
        $this->image_link = (string) ($p->image_link ?? '');
        $this->imageMode = (! $p->image_url && $p->image_link) ? 'url' : 'upload';

        $this->comboItems = $p->comboItems->map(fn($ci) => [
            'variant_id' => $ci->variant_id,
            'product' => $ci->variant?->product?->name_en ?? '—',
            'variant' => $ci->variant?->name_en ?? '—',
            'size' => $ci->variant?->size?->name_en,
            'color' => $ci->variant?->color?->name_en,
            'sku' => $ci->variant?->sku ?? '',
            'price' => (float) ($ci->variant?->price ?? 0),
            'quantity' => (int) $ci->quantity,
        ])->values()->all();
    }

    #[Computed]
    public function scopedClientId(): ?int
    {
        $id = auth()->user()?->client_id;

        return $id ? (int) $id : null;
    }

    #[Computed]
    public function clientOptions()
    {
        return Client::where('is_active', true)->orderBy('name_en')->get(['id', 'name_en', 'name_kh']);
    }

    protected function effectiveClientId()
    {
        return $this->scopedClientId ?? $this->client_id;
    }

    public function updatedClientId(): void
    {
        $this->category_id = '';
        $this->brand_id = '';
        $this->comboItems = [];
        $this->variantSearch = '';
    }

    public function clearImage(): void
    {
        $this->image = null;
        $this->existingImage = null;
        $this->image_link = '';
        $this->remove_image = $this->editingId !== null;
    }

    public function addComboItem(string $variantId): void
    {
        foreach ($this->comboItems as $k => $item) {
            if ($item['variant_id'] === $variantId) {
                $this->comboItems[$k]['quantity'] = (int) $item['quantity'] + 1;

                return;
            }
        }

        $v = Variant::with(['product', 'size', 'color'])
            ->whereHas('product', fn($q) => $q
                ->where('client_id', $this->effectiveClientId())
                ->where(fn($t) => $t->whereNull('type')->orWhere('type', '!=', 2)))
            ->findOrFail($variantId);

        $this->comboItems[] = [
            'variant_id' => $v->id,
            'product' => $v->product->name_en,
            'variant' => $v->name_en,
            'size' => $v->size?->name_en,
            'color' => $v->color?->name_en,
            'sku' => $v->sku,
            'price' => (float) $v->price,
            'quantity' => 1,
        ];
    }


    public function removeComboItem(int $index): void
    {
        unset($this->comboItems[$index]);
        $this->comboItems = array_values($this->comboItems);
    }
    protected function rules(): array
    {
        $clientId = (int) $this->effectiveClientId();

        return [
            'client_id' => [$this->scopedClientId ? 'nullable' : 'required', 'exists:clients,id'],
            'type' => ['required', 'integer', Rule::in([0, 1, 2])],
            'category_id' => [
                'nullable',
                // Shared (no client) OR this client's own category.
                Rule::exists('categories', 'id')->where(
                    fn($q) => $q->where(
                        fn($q) => $q->whereNull('client_id')->orWhere('client_id', $clientId)
                    )
                ),
            ],
            'brand_id' => [
                'nullable',
                Rule::exists('brands', 'id')->where(
                    fn($q) => $q->where(
                        fn($q) => $q->whereNull('client_id')->orWhere('client_id', $clientId)
                    )
                ),
            ],
            'name_en' => [
                'required',
                'string',
                'max:255',
                Rule::unique('products', 'name_en')->where('client_id', $clientId)->ignore($this->editingId),
            ],
            'name_kh' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'imageMode' => ['required', Rule::in(['upload', 'url'])],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'image_link' => ['nullable', 'url', 'max:2048'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'is_active' => ['boolean'],
            'comboItems' => [$this->type === 2 ? 'required' : 'nullable', 'array', ...($this->type === 2 ? ['min:1'] : [])],
            'comboItems.*.variant_id' => ['required', 'uuid', 'exists:variants,id', 'distinct'],
            'comboItems.*.quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    protected function messages(): array
    {
        return [
            'client_id.required' => __('Client is required.'),
            'name_en.required' => __('English product name is required.'),
            'name_en.unique' => __('This product name already exists for this client.'),
            'base_price.required' => __('Product base price is required.'),
            'image.image' => __('The uploaded file must be an image.'),
            'image.max' => __('Image size cannot exceed 5MB.'),
            'image_link.url' => __('Please enter a valid image URL.'),
            'comboItems.required' => __('Please add at least one product to this combo.'),
            'comboItems.min' => __('Please add at least one product to this combo.'),
        ];
    }

    public function save(ImageUploadService $img): void
    {
        if ($this->scopedClientId) {
            $this->client_id = $this->scopedClientId;
        }

        try {
            $this->validate();
        } catch (ValidationException $e) {
            $this->toast('error', $e->validator->errors()->first());
            throw $e; // keeps inline @error messages under the fields
        }

        $data = [
            'client_id' => $this->client_id,
            'category_id' => $this->category_id ?: null,
            'brand_id' => $this->brand_id ?: null,
            'type' => $this->type,
            'name_en' => $this->name_en,
            'name_kh' => $this->name_kh ?: null,
            'description' => $this->description ?: null,
            'base_price' => $this->base_price,
            'is_active' => $this->is_active,
        ];

        try {
            DB::transaction(function () use ($data, $img) {
                if ($this->editingId) {
                    $product = Product::query()
                        ->when($this->scopedClientId, fn($q, $id) => $q->where('client_id', $id))
                        ->findOrFail($this->editingId);

                    unset($data['client_id']);

                    if ($this->imageMode === 'url') {
                        $data['image_link'] = trim($this->image_link) ?: null;
                        if ($product->image_url) {
                            $img->delete($product->image_url);
                            $data['image_url'] = null;
                        }
                    } else {
                        $data['image_link'] = null;
                        if ($this->image) {
                            $new = $img->upload($this->image, 'products');
                            $img->delete($product->image_url);
                            $data['image_url'] = $new;
                        } elseif ($this->remove_image) {
                            $img->delete($product->image_url);
                            $data['image_url'] = null;
                        }
                    }

                    $product->update($data);
                } else {
                    if ($this->imageMode === 'url') {
                        $data['image_link'] = trim($this->image_link) ?: null;
                        $data['image_url'] = null;
                    } elseif ($this->image) {
                        $data['image_url'] = $img->upload($this->image, 'products');
                        $data['image_link'] = null;
                    }

                    $product = Product::create(['id' => (string) Str::uuid(), ...$data]);

                    if (in_array($this->type, [1, 2], true)) {
                        $prefix = $this->type === 2 ? 'COMBO' : 'SVC';
                        Variant::create([
                            'id' => (string) Str::uuid(),
                            'product_id' => $product->id,
                            'sku' => "C{$product->client_id}-{$prefix}-" . strtoupper(Str::random(6)),
                            'name_en' => $this->type === 2 ? 'Default Set' : 'Standard',
                            'price' => $this->base_price,
                            'cost_price' => 0,
                            'is_active' => $this->is_active,
                        ]);
                    }
                }

                ProductComboItem::where('combo_product_id', $product->id)->delete();

                if ($this->type === 2) {
                    foreach ($this->comboItems as $item) {
                        ProductComboItem::create([
                            'combo_product_id' => $product->id,
                            'variant_id' => $item['variant_id'],
                            'quantity' => (int) $item['quantity'],
                        ]);
                    }
                }
            });
        } catch (\Throwable $e) {
            report($e);

            $this->toast(
                'error',
                app()->isLocal()
                    ? __('System error: :msg', ['msg' => $e->getMessage()])
                    : __('Failed to save product. Please try again.')
            );

            return;
        }

        $this->toast('success', $this->editingId ? __('Product updated successfully.') : __('Product created successfully.'));
        $this->redirectRoute('admin.products', navigate: true);
    }


    public function render()
    {
        $clientId = $this->effectiveClientId();
        $search = trim($this->variantSearch);
        $term = '%' . $search . '%';

        $comboProducts = ($this->type === 2 && $clientId)
            ? Product::query()
            ->where('client_id', $clientId)
            ->where('is_active', true)
            ->where(fn($t) => $t->whereNull('type')->orWhere('type', '!=', 2))
            ->whereHas('variants', fn($q) => $q->where('is_active', true))
            ->when($search !== '', fn($q) => $q->where(fn($w) => $w
                ->where('name_en', 'ilike', $term)
                ->orWhere('name_kh', 'ilike', $term)
                ->orWhereHas('variants', fn($v) => $v
                    ->where('is_active', true)
                    ->where(fn($vw) => $vw->where('sku', 'ilike', $term)->orWhere('name_en', 'ilike', $term)))))
            ->with(['variants' => fn($q) => $q
                ->where('is_active', true)
                ->with(['size:id,name_en', 'color:id,name_en,code'])
                ->orderBy('name_en')
                ->orderBy('size_id')])
            ->orderBy('name_en')
            ->limit(15)
            ->get(['id', 'name_en', 'name_kh', 'image_url', 'image_link'])
            : collect();

        return view('livewire.admin.catalog.product-form-page', [
            'formCategories' => Category::query()
                ->where(fn($q) => $q->whereNull('client_id')
                    ->when($clientId, fn($q) => $q->orWhere('client_id', $clientId)))
                ->orderBy('name_en')
                ->get(['id', 'name_en']),
            'formBrands' => $clientId
                ? Brand::where(fn($q) => $q->whereNull('client_id')->orWhere('client_id', $clientId))
                ->orderBy('name_en')->get(['id', 'name_en'])
                : collect(),
            'comboProducts' => $comboProducts,
        ]);
    }
}
