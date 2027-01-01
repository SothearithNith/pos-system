<?php

namespace App\Livewire\Admin\Catalog;

use App\Livewire\Concerns\BuildsVariants;
use App\Livewire\Concerns\WithAlerts;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Client;
use App\Models\Color;
use App\Models\Size;
use App\Models\Product;
use App\Models\ProductComboItem;
use App\Models\SerialNumber;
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
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Validation\ValidationException;

#[Layout('layouts.app')]
#[Title('Product')]
class ProductFormPage extends Component
{
    use WithFileUploads;
    use WithAlerts;
    use BuildsVariants;

    #[Locked]
    public ?string $editingId = null;

    public $client_id = '';
    public $category_id = '';
    public $brand_id = '';
    public $unit_id = '';
    public bool $has_serial = false;
    public bool $hasVariants = false; // new standard product only

    // ---- Variant builder ----
    public array $colorIds = [];
    public array $sizeIds = [];
    public array $variantData = []; // ['c1_s2' => ['price', 'cost', 'sku', 'barcode']]
    public int $type = 0; // 0 = standard, 1 = service, 2 = combo
    public string $name_en = '';
    public string $name_kh = '';
    public string $description = '';
    public $base_price = '';
    public $cost_price = ''; // buy price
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
    public ?int $choiceLine = null; // the line that the next taps add choices to

    /** New versions: one photo per color, keyed by color id. */
    public array $colorImages = [];
    public array $colorLinks = []; // or a link; an uploaded file wins

    public function mount(?string $product = null): void
    {
        $this->client_id = $this->scopedClientId ?? '';

        if (! $product) {
            return;
        }

        $p = Product::query()
            ->when($this->scopedClientId, fn ($q, $id) => $q->where('client_id', $id))
            ->with(['comboItems.variant.product', 'comboItems.variant.size', 'comboItems.variant.color'])
            ->findOrFail($product);

        $this->editingId = $p->id;
        $this->client_id = $p->client_id;
        $this->category_id = $p->category_id ?? '';
        $this->brand_id = $p->brand_id ?? '';
        $this->type = (int)$p->type;
        $this->unit_id = $p->unit_id ?? '';
        $this->has_serial = (bool) $p->has_serial;
        $this->name_en = $p->name_en;
        $this->name_kh = (string)$p->name_kh;
        $this->description = (string)$p->description;
        $this->base_price = $p->base_price;
        $this->is_active = (bool)$p->is_active;

        $all = Variant::where('product_id', $p->id)->orderBy('created_at')->get();
        if ($first = $all->first()) {
            $this->cost_price = (float) $first->cost_price ?: '';
            if ($all->count() === 1 && ! $first->color_id && ! $first->size_id) {
                $this->base_price = $first->price;
            }
        }

        $this->existingImage = $p->image_url ? app(ImageUploadService::class)->url($p->image_url) : null;
        $this->image_link = (string) ($p->image_link ?? '');
        $this->imageMode = (! $p->image_url && $p->image_link) ? 'url' : 'upload';

        $this->comboItems = $p->comboItems
            ->sortBy('id')
            ->groupBy(fn ($ci) => $ci->group_no === null ? "v{$ci->variant_id}" : "g{$ci->group_no}")
            ->map(fn ($rows) => [
                'name' => (string) $rows->first()->group_name,
                'quantity' => (int) $rows->first()->quantity,
                'options' => $rows->filter(fn ($ci) => $ci->variant)
                    ->map(fn ($ci) => $this->comboOption($ci->variant))->values()->all(),
            ])
            ->filter(fn ($line) => $line['options'])
            ->values()->all();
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

    #[Computed]
    public function colors()
    {
        return Color::where(fn ($q) => $q->whereNull('client_id')->orWhere('client_id', (int) $this->effectiveClientId()))
            ->orderBy('name_en')->get();
    }

    #[Computed]
    public function sizes()
    {
        return Size::where(fn ($q) => $q->whereNull('client_id')->orWhere('client_id', (int) $this->effectiveClientId()))
            ->orderBy('id')->get();
    }

    /** The variants that saving the form will create. */
    public function combos(): array
    {
        if ($this->type !== 0) {
            return [];
        }

        $picked = $this->colorIds || $this->sizeIds;

        if (! $this->editingId && ! $this->hasVariants) {
            return [['key' => 'c0_s0', 'color' => null, 'size' => null]];
        }

        if (! $picked) {
            return [];
        }

        $colors = $this->colorIds ? $this->colors->whereIn('id', $this->colorIds)->values()->all() : [null];
        $sizes = $this->sizeIds ? $this->sizes->whereIn('id', $this->sizeIds)->values()->all() : [null];

        $existing = $this->editingId
            ? Variant::where('product_id', $this->editingId)->get(['color_id', 'size_id'])
            ->map(fn ($v) => 'c' . ($v->color_id ?? 0) . '_s' . ($v->size_id ?? 0))->all()
            : [];

        $rows = [];
        foreach ($colors as $color) {
            foreach ($sizes as $size) {
                $key = 'c' . ($color?->id ?? 0) . '_s' . ($size?->id ?? 0);

                if (! in_array($key, $existing)) {
                    $rows[] = ['key' => $key, 'color' => $color, 'size' => $size];
                }
            }
        }

        return $rows;
    }

    protected function effectiveClientId()
    {
        return $this->scopedClientId ?? $this->client_id;
    }

    public function updatedClientId(): void
    {
        $this->category_id = '';
        $this->brand_id = '';
        $this->unit_id = '';
        $this->has_serial = false;
        $this->reset(['colorIds', 'sizeIds', 'variantData']);
        $this->comboItems = [];
        $this->choiceLine = null;
        $this->colorImages = [];
        $this->colorLinks = [];
        $this->variantSearch = '';
    }

    public function updatedType(): void
    {
        if ($this->type !== 0) {
            $this->has_serial = false;
        }
    }

    public function updatedUnitId(): void
    {
        if ($this->selectedUnit()?->allow_decimal) {
            $this->has_serial = false;
        }
    }

    protected function selectedUnit(): ?Unit
    {
        return $this->unit_id ? Unit::find($this->unit_id) : null;
    }

    protected function hasSerialRecords(): bool
    {
        return $this->editingId && SerialNumber::whereIn(
            'variant_id',
            Variant::where('product_id', $this->editingId)->select('id')
        )->exists();
    }

    public function clearImage(): void
    {
        $this->image = null;
        $this->existingImage = null;
        $this->image_link = '';
        $this->remove_image = $this->editingId !== null;
    }

    protected function comboOption(Variant $v): array
    {
        return [
            'variant_id' => $v->id,
            'label' => collect([$v->product?->name_en, $v->color?->name_en, $v->size?->name_en])->filter()->implode(' / '),
            'service' => (int) $v->product?->type === 1,
            'price' => (float) $v->price,
            'cost' => (float) $v->cost_price,
            'image' => $this->comboImage($v),
        ];
    }

    /** The variant's photo, or else the product's. An uploaded file wins over a link. */
    private function comboImage(Variant $v): ?string
    {
        foreach ([$v, $v->product] as $model) {
            if ($model?->image_url) {
                return app(ImageUploadService::class)->url($model->image_url);
            }

            if ($model?->image_link) {
                return $model->image_link;
            }
        }

        return null;
    }

    /** Variants this client may put in a set. */
    protected function comboVariants()
    {
        return Variant::with(['product', 'size', 'color'])
            ->whereHas('product', fn ($q) => $q
                ->where('client_id', $this->effectiveClientId())
                ->where(fn ($t) => $t->whereNull('type')->orWhere('type', '!=', 2)));
    }

    public function addComboItem(string $variantId): void
    {
        $this->addToSet(collect([$this->comboVariants()->findOrFail($variantId)]));
    }

    /** One tap: a line where the customer picks any size of this color. */
    public function addComboSizes(string $variantId): void
    {
        $v = $this->comboVariants()->findOrFail($variantId);

        $this->addToSet($this->comboVariants()
            ->where('product_id', $v->product_id)
            ->where('color_id', $v->color_id)
            ->where('is_active', true)
            ->orderBy('size_id')
            ->get());
    }

    protected function addToSet($variants): void
    {
        $used = collect($this->comboItems)->flatMap(fn ($l) => array_column($l['options'], 'variant_id'))->all();
        $new = $variants->whereNotIn('id', $used)->map(fn ($v) => $this->comboOption($v))->values()->all();

        if (! $new) {
            $this->toast('error', __('This item is already in the set.'));

            return;
        }

        if ($this->choiceLine !== null && isset($this->comboItems[$this->choiceLine])) {
            array_push($this->comboItems[$this->choiceLine]['options'], ...$new);
        } else {
            $this->comboItems[] = ['name' => '', 'quantity' => 1, 'options' => $new];
        }
    }

    public function chooseInto(?int $index): void
    {
        $this->choiceLine = $index;
    }

    public function removeComboOption(int $line, string $variantId): void
    {
        $options = array_values(array_filter(
            $this->comboItems[$line]['options'] ?? [],
            fn ($o) => $o['variant_id'] !== $variantId
        ));

        if (! $options) {
            $this->removeComboItem($line);

            return;
        }

        $this->comboItems[$line]['options'] = $options;
    }

    public function removeComboItem(int $index): void
    {
        unset($this->comboItems[$index]);
        $this->comboItems = array_values($this->comboItems);
        $this->choiceLine = null;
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
                    fn ($q) => $q->where(
                        fn ($q) => $q->whereNull('client_id')->orWhere('client_id', $clientId)
                    )
                ),
            ],
            'brand_id' => [
                'nullable',
                Rule::exists('brands', 'id')->where(
                    fn ($q) => $q->where(
                        fn ($q) => $q->whereNull('client_id')->orWhere('client_id', $clientId)
                    )
                ),
            ],
            'unit_id' => [
                'required',
                Rule::exists('units', 'id')->where(
                    fn ($q) => $q->where(
                        fn ($q) => $q->whereNull('client_id')->orWhere('client_id', $clientId)
                    )
                ),
            ],
            'has_serial' => ['boolean', function ($attribute, $value, $fail) {
                if ($value && $this->type !== 0) {
                    $fail(__('Only standard products can use serial numbers.'));
                } elseif ($value && $this->selectedUnit()?->allow_decimal) {
                    $fail(__('Serial numbers need a unit without decimals.'));
                } elseif (! $value && $this->hasSerialRecords()) {
                    $fail(__('This product already has serial numbers, so this cannot be turned off.'));
                }
            }],
            'hasVariants' => ['boolean', function ($attribute, $value, $fail) {
                if (! $this->editingId && $this->type === 0 && $value && ! $this->combos()) {
                    $fail(__('Choose at least one color or size.'));
                }
            }],
            'colorImages.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'colorLinks.*' => ['nullable', 'url:http,https', 'max:2048'],
            'variantData.*.price' => ['nullable', 'numeric', 'min:0'],
            'variantData.*.cost' => ['nullable', 'numeric', 'min:0'],
            'variantData.*.sku' => ['nullable', 'string', 'max:100', 'distinct:ignore_case', Rule::unique('variants', 'sku')],
            'variantData.*.barcode' => ['nullable', 'string', 'max:100', 'distinct', Rule::unique('variants', 'barcode')],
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
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['boolean'],
            'comboItems' => [$this->type === 2 ? 'required' : 'nullable', 'array', ...($this->type === 2 ? ['min:1'] : [])],
            'comboItems.*.name' => ['nullable', 'string', 'max:100'],
            'comboItems.*.quantity' => ['required', 'integer', 'min:1'],
            'comboItems.*.options' => ['required', 'array', 'min:1', function ($attribute, $value, $fail) {
                $ids = array_column($value, 'variant_id');

                if ($this->type === 2 && $this->comboVariants()->whereIn('id', $ids)->count() !== count($ids)) {
                    $fail(__('An item in this set is no longer available.'));
                }
            }],
            'comboItems.*.options.*.variant_id' => ['required', 'uuid', 'distinct'],
        ];
    }

    protected function messages(): array
    {
        return [
            'client_id.required' => __('Client is required.'),
            'unit_id.required' => __('Unit is required.'),
            'variantData.*.sku.unique' => __('This SKU is already used.'),
            'variantData.*.sku.distinct' => __('Two variants have the same SKU.'),
            'variantData.*.barcode.unique' => __('This barcode is already used.'),
            'variantData.*.barcode.distinct' => __('Two variants have the same barcode.'),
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

        // Forget inputs of colors or sizes that were unticked.
        $combos = $this->combos();
        $this->variantData = array_intersect_key($this->variantData, array_flip(array_column($combos, 'key')));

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
            'unit_id' => $this->unit_id,
            'has_serial' => $this->type === 0 && $this->has_serial,
            'type' => $this->type,
            'name_en' => $this->name_en,
            'name_kh' => $this->name_kh ?: null,
            'description' => $this->description ?: null,
            'base_price' => $this->base_price,
            'is_active' => $this->is_active,
        ];

        try {
            $createdId = null;

            // Empty buy price: a combo adds up its items, everything else is 0.
            $buy = $this->cost_price !== '' && $this->cost_price !== null
                ? $this->cost_price
                : ($this->type === 2 ? collect($this->comboItems)->sum(fn ($l) => max(array_column($l['options'], 'cost')) * (int) $l['quantity']) : 0);

            DB::transaction(function () use ($data, $img, $combos, $buy, &$createdId) {
                if (! $this->editingId) {
                    // Lock the client row so two saves at once cannot both take the last slot.
                    $client = Client::lockForUpdate()->findOrFail($data['client_id']);

                    if ($client->productLimitReached()) {
                        throw ValidationException::withMessages(['client_id' => $this->limitMessage($client)]);
                    }
                }

                if ($this->editingId) {
                    $product = Product::query()
                        ->when($this->scopedClientId, fn ($q, $id) => $q->where('client_id', $id))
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

                    $product->forceFill($data)->save();

                    // One-version product: keep its variant prices in step.
                    $all = Variant::where('product_id', $product->id)->get();
                    if ($all->count() === 1 && ! $all[0]->color_id && ! $all[0]->size_id) {
                        $all[0]->update(['price' => $this->base_price, 'cost_price' => $buy]);
                    }
                } else {
                    if ($this->imageMode === 'url') {
                        $data['image_link'] = trim($this->image_link) ?: null;
                        $data['image_url'] = null;
                    } elseif ($this->image) {
                        $data['image_url'] = $img->upload($this->image, 'products');
                        $data['image_link'] = null;
                    }

                    $product = new Product();
                    $product->forceFill(['id' => (string) Str::uuid(), ...$data])->save();

                    if ($this->type !== 0) {
                        $prefix = [1 => 'SVC', 2 => 'COMBO'][$this->type];
                        Variant::create([
                            'id' => (string) Str::uuid(),
                            'product_id' => $product->id,
                            'sku' => "C{$product->client_id}-{$prefix}-" . strtoupper(Str::random(6)),
                            'name_en' => $this->type === 2 ? 'Default Set' : 'Standard',
                            'price' => $this->base_price,
                            'cost_price' => $buy,
                            'is_active' => $this->is_active,
                        ]);
                    }
                }

                $createdId = $product->id;

                $colorPaths = [];

                foreach ($combos as $combo) {
                    $colorId = $combo['color']?->id;
                    $sibling = null;
                    $link = trim($this->colorLinks[$colorId ?? 0] ?? '');

                    if ($colorId && ! empty($this->colorImages[$colorId])) {
                        $colorPaths[$colorId] ??= $img->upload($this->colorImages[$colorId], 'variants');
                    } elseif ($link === '' && $this->editingId) {
                        $sibling = Variant::where('product_id', $product->id)->where('color_id', $colorId)
                            ->where(fn ($q) => $q->whereNotNull('image_url')->orWhereNotNull('image_link'))->first();
                    }

                    $input = $this->variantData[$combo['key']] ?? [];

                    Variant::create([
                        'id' => (string) Str::uuid(),
                        'product_id' => $product->id,
                        'image_url' => $colorPaths[$colorId] ?? $sibling?->image_url,
                        'image_link' => isset($colorPaths[$colorId]) ? null : ($link ?: $sibling?->image_link),
                        'color_id' => $combo['color']?->id,
                        'size_id' => $combo['size']?->id,
                        'sku' => trim($input['sku'] ?? '') ?: $this->uniqueSku([$product->name_en, $combo['color']?->name_en, $combo['size']?->name_en]),
                        'barcode' => trim($input['barcode'] ?? '') ?: null,
                        'name_en' => $product->name_en,
                        'name_kh' => $product->name_kh,
                        'price' => ($input['price'] ?? '') !== '' ? $input['price'] : $this->base_price,
                        'cost_price' => ($input['cost'] ?? '') !== '' ? $input['cost'] : $buy,
                        'is_active' => true,
                    ]);
                }

                $this->syncCombo($product, $buy);
            });
        } catch (ValidationException $e) {
            $this->toast('error', $e->validator->errors()->first());
            throw $e;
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
        $params = ['focus' => $createdId];
        $this->redirectRoute('admin.products', $params, navigate: true);
    }


    protected function syncCombo(Product $product, $buy): void
    {
        ProductComboItem::where('combo_product_id', $product->id)->delete();

        if ($this->type !== 2) {
            return;
        }

        foreach (array_values($this->comboItems) as $index => $line) {
            $isChoice = count($line['options']) > 1;

            foreach ($line['options'] as $option) {
                ProductComboItem::forceCreate([
                    'combo_product_id' => $product->id,
                    'variant_id' => $option['variant_id'],
                    'quantity' => (int) $line['quantity'],
                    'group_no' => $isChoice ? $index + 1 : null,
                    'group_name' => $isChoice ? (trim($line['name']) ?: null) : null,
                ]);
            }
        }

        // One set version. Size versions from the earlier design are switched off.
        $all = Variant::where('product_id', $product->id)->get();
        $main = $all->firstWhere('size_id', null);
        $data = ['price' => $this->base_price, 'cost_price' => $buy, 'is_active' => true];

        $main ? $main->update($data) : $main = Variant::create($data + [
            'id' => (string) Str::uuid(),
            'product_id' => $product->id,
            'sku' => $this->uniqueSku([$product->name_en, 'set']),
            'name_en' => 'Default Set',
        ]);

        $all->where('id', '!=', $main->id)->each->update(['is_active' => false]);
    }

    protected function limitMessage(Client $client): string
    {
        return __('Product limit reached (:max). Upgrade the plan or delete a product.', ['max' => $client->maxProducts()]);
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
            ->where(fn ($t) => $t->whereNull('type')->orWhere('type', '!=', 2))
            ->whereHas('variants', fn ($q) => $q->where('is_active', true))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name_en', 'ilike', $term)
                ->orWhere('name_kh', 'ilike', $term)
                ->orWhereHas('variants', fn ($v) => $v
                    ->where('is_active', true)
                    ->where(fn ($vw) => $vw->where('sku', 'ilike', $term)->orWhere('name_en', 'ilike', $term)))))
            ->with(['variants' => fn ($q) => $q
                ->where('is_active', true)
                ->with(['size:id,name_en', 'color:id,name_en,code'])
                ->orderBy('name_en')
                ->orderBy('size_id')])
            ->orderBy('name_en')
            ->limit(15)
            ->get(['id', 'type', 'name_en', 'name_kh', 'image_url', 'image_link'])
            : collect();

        $units = $clientId
            ? Unit::where(fn ($q) => $q->whereNull('client_id')->orWhere('client_id', $clientId))
            ->where(fn ($q) => $q->where('is_active', true)
                ->when($this->unit_id, fn ($q) => $q->orWhere('id', $this->unit_id)))
            ->orderBy('name_en')->get()
            : collect();

        $comboStock = Stock::whereIn('variant_id', $comboProducts->flatMap(fn ($p) => $p->variants->pluck('id')))
            ->get()
            ->groupBy('variant_id')
            ->map(fn ($rows) => (int) $rows->sum('quantity'));

        $planClient = ! $this->editingId && $clientId ? Client::with('plan')->find($clientId) : null;

        // Stock of the items already in the set, to show how many sets can be sold.
        $setStock = Stock::whereIn('variant_id', collect($this->comboItems)->flatMap(fn ($l) => array_column($l['options'], 'variant_id')))
            ->get()->groupBy('variant_id')->map(fn ($rows) => (int) $rows->sum('quantity'));

        return view('livewire.admin.catalog.product-form-page', [
            'setStock' => $setStock,
            'maxProducts' => $planClient?->maxProducts(),
            'productCount' => $planClient ? $planClient->products()->count() : 0,
            'limitReached' => (bool) $planClient?->productLimitReached(),
            'unitOptions' => $units->map(fn ($u) => ['id' => $u->id, 'name_en' => "{$u->name_en} ({$u->short_name})"])->all(),
            'unitAllowsDecimal' => (bool) $units->firstWhere('id', (int) $this->unit_id)?->allow_decimal,
            'comboStock' => $comboStock,
            'combos' => $this->combos(),
            'existingVariants' => $this->editingId
                ? Variant::with(['color', 'size'])->where('product_id', $this->editingId)->get()
                : collect(),
            'formCategories' => Category::query()
                ->where(fn ($q) => $q->whereNull('client_id')
                    ->when($clientId, fn ($q) => $q->orWhere('client_id', $clientId)))
                ->whereNull('parent_id')
                ->with('children')
                ->orderBy('name_en')
                ->get()
                ->flatMap(fn ($category) => collect([
                    [
                        'id' => $category->id,
                        'name_en' => db_translation($category, 'name'),
                        'disabled' => true,
                    ],
                ])->merge(
                    $category->children->map(fn ($child) => [
                        'id' => $child->id,
                        'name_en' => '　↳ ' . db_translation($child, 'name'),
                    ])
                ))
                ->values()
                ->all(),
            'formBrands' => $clientId
                ? Brand::where(fn ($q) => $q->whereNull('client_id')->orWhere('client_id', $clientId))
                ->orderBy('name_en')->get(['id', 'name_en'])
                : collect(),
            'comboProducts' => $comboProducts,
        ]);
    }
}
