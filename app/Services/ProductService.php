<?php

namespace App\Services;

use App\Livewire\Concerns\BuildsVariants;
use App\Models\Client;
use App\Models\Color;
use App\Models\Product;
use App\Models\ProductComboItem;
use App\Models\Size;
use App\Models\Variant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductService
{
    use BuildsVariants;

    public function __construct(private ImageUploadService $images)
    {
    }

    /** Create (no $product) or partly update. Same rules as the web form. */
    public function save(array $data, ?Product $product = null): Product
    {
        $uploaded = [];
        $obsolete = [];

        try {
            $saved = DB::transaction(function () use ($data, $product, &$uploaded, &$obsolete) {
                $creating = ! $product;
                $type = (int) ($data['type'] ?? $product?->type ?? 0);

                if ($creating) {
                    $client = Client::lockForUpdate()->findOrFail($data['client_id']);

                    if ($client->productLimitReached()) {
                        throw ValidationException::withMessages([
                            'client_id' => "Product limit reached ({$client->maxProducts()}).",
                        ]);
                    }
                }

                $fields = collect($data)->only([
                    'category_id', 'brand_id', 'unit_id', 'has_serial', 'name_en', 'name_kh',
                    'description', 'base_price', 'is_active', 'image_link',
                ])->all();
                $fields['type'] = $type;

                if ($type !== 0) {
                    $fields['has_serial'] = false;
                }

                if (! empty($data['image'])) {
                    $uploaded[] = $fields['image_url'] = $this->images->upload($data['image'], 'products');
                    $fields['image_link'] = null;
                    $obsolete[] = $product?->image_url;
                } elseif (! empty($data['remove_image'])) {
                    $fields['image_url'] = $fields['image_link'] = null;
                    $obsolete[] = $product?->image_url;
                } elseif (! empty($data['image_link'])) {
                    $fields['image_url'] = null;
                    $obsolete[] = $product?->image_url;
                }

                if ($creating) {
                    $product = new Product();
                    $product->forceFill([
                        'id' => (string) Str::uuid(),
                        'client_id' => $data['client_id'],
                        ...$fields,
                    ])->save();
                } else {
                    $product->forceFill($fields)->save();
                    $this->syncSingleVariant($product, $data);
                }

                if ($type === 0) {
                    $this->addVariants($product, $data, $creating, $uploaded);
                } elseif ($type === 1 && ! Variant::where('product_id', $product->id)->exists()) {
                    Variant::create([
                        'id' => (string) Str::uuid(),
                        'product_id' => $product->id,
                        'sku' => "C{$product->client_id}-SVC-" . strtoupper(Str::random(6)),
                        'name_en' => 'Standard',
                        'price' => $product->base_price,
                        'cost_price' => $data['cost_price'] ?? 0,
                        'is_active' => true,
                    ]);
                }

                if ($type === 2) {
                    $this->syncCombo($product, $data);
                } else {
                    ProductComboItem::where('combo_product_id', $product->id)->delete();
                }

                return $product;
            });
        } catch (\Throwable $e) {
            foreach ($uploaded as $path) {
                $this->images->delete($path);
            }

            throw $e;
        }

        foreach (array_filter($obsolete) as $path) {
            $this->images->delete($path);
        }

        return $saved;
    }

    /** A product with one version keeps that version's prices in step. */
    private function syncSingleVariant(Product $product, array $data): void
    {
        $all = Variant::where('product_id', $product->id)->get();

        if ($all->count() !== 1 || $all[0]->color_id || $all[0]->size_id) {
            return;
        }

        $changes = [];
        if (isset($data['base_price'])) {
            $changes['price'] = $data['base_price'];
        }
        if (isset($data['cost_price'])) {
            $changes['cost_price'] = $data['cost_price'];
        }

        if ($changes) {
            $all[0]->update($changes);
        }
    }

    /** Every color x size that does not exist yet becomes one variant. */
    private function addVariants(Product $product, array $data, bool $creating, array &$uploaded): void
    {
        $colorIds = $data['color_ids'] ?? [];
        $sizeIds = $data['size_ids'] ?? [];

        if (! $creating && ! $colorIds && ! $sizeIds) {
            return;
        }

        $colors = $colorIds ? Color::whereIn('id', $colorIds)->orderBy('name_en')->get()->all() : [null];
        $sizes = $sizeIds ? Size::whereIn('id', $sizeIds)->orderBy('id')->get()->all() : [null];

        $key = fn ($color, $size) => (int) $color . ':' . (int) $size;
        $existing = Variant::where('product_id', $product->id)->get()
            ->map(fn ($v) => $key($v->color_id, $v->size_id))->all();
        $inputs = collect($data['variants'] ?? [])
            ->keyBy(fn ($v) => $key($v['color_id'] ?? 0, $v['size_id'] ?? 0));
        $paths = [];

        foreach ($colors as $color) {
            foreach ($sizes as $size) {
                $k = $key($color?->id, $size?->id);

                if (in_array($k, $existing)) {
                    continue;
                }

                $input = $inputs[$k] ?? [];
                $file = $color ? ($data['color_images'][$color->id] ?? null) : null;
                $link = $color ? ($data['color_links'][$color->id] ?? null) : null;
                $sibling = null;

                if ($file && ! isset($paths[$color->id])) {
                    $uploaded[] = $paths[$color->id] = $this->images->upload($file, 'variants');
                } elseif (! $file && ! $link && ! $creating && $color) {
                    $sibling = Variant::where('product_id', $product->id)->where('color_id', $color->id)
                        ->where(fn ($q) => $q->whereNotNull('image_url')->orWhereNotNull('image_link'))->first();
                }

                $path = $color ? ($paths[$color->id] ?? null) : null;

                Variant::create([
                    'id' => (string) Str::uuid(),
                    'product_id' => $product->id,
                    'color_id' => $color?->id,
                    'size_id' => $size?->id,
                    'image_url' => $path ?? $sibling?->image_url,
                    'image_link' => $path ? null : ($link ?: $sibling?->image_link),
                    'sku' => ($input['sku'] ?? null) ?: $this->uniqueSku([$product->name_en, $color?->name_en, $size?->name_en]),
                    'barcode' => ($input['barcode'] ?? null) ?: null,
                    'name_en' => $product->name_en,
                    'name_kh' => $product->name_kh,
                    'price' => $input['price'] ?? $product->base_price,
                    'cost_price' => $input['cost_price'] ?? $data['cost_price'] ?? 0,
                    'is_active' => true,
                ]);
            }
        }
    }

    /** Rows sharing a group_no are choices for one line. The first is included in the price. */
    private function syncCombo(Product $product, array $data): void
    {
        $items = $data['combo_items'] ?? null;
        $cost = $data['cost_price'] ?? null;

        if ($items !== null) {
            ProductComboItem::where('combo_product_id', $product->id)->delete();

            $sizes = collect($items)->whereNotNull('group_no')->countBy('group_no');

            foreach ($items as $item) {
                $group = $item['group_no'] ?? null;
                $isChoice = $group !== null && $sizes[$group] > 1;

                ProductComboItem::forceCreate([
                    'combo_product_id' => $product->id,
                    'variant_id' => $item['variant_id'],
                    'quantity' => (int) $item['quantity'],
                    'group_no' => $isChoice ? (int) $group : null,
                    'group_name' => $isChoice ? ($item['group_name'] ?? null) : null,
                ]);
            }

            if ($cost === null) {
                $costs = Variant::whereIn('id', array_column($items, 'variant_id'))->pluck('cost_price', 'id');
                $cost = collect($items)
                    ->groupBy(fn ($i) => $i['group_no'] ?? 'v' . $i['variant_id'])
                    ->sum(fn ($line) => $line->max(fn ($i) => (float) $costs[$i['variant_id']]) * (int) $line[0]['quantity']);
            }
        }

        $all = Variant::where('product_id', $product->id)->get();
        $main = $all->firstWhere('size_id', null);
        $values = ['price' => $product->base_price, 'is_active' => true];

        if ($cost !== null) {
            $values['cost_price'] = $cost;
        }

        $main ? $main->update($values) : $main = Variant::create($values + [
            'id' => (string) Str::uuid(),
            'product_id' => $product->id,
            'sku' => $this->uniqueSku([$product->name_en, 'set']),
            'name_en' => 'Default Set',
        ]);

        $all->where('id', '!=', $main->id)->each->update(['is_active' => false]);
    }
}
