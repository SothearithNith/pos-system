<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Size;
use App\Models\Variant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VariantService
{
    public function __construct(private ImageUploadService $images) {}

    /** One variant per size in size_ids, or a single variant without it. */
    public function create(array $data, ?UploadedFile $image = null): Collection
    {
        $sizeIds = $data['size_ids'] ?? [];
        unset($data['size_ids'], $data['image'], $data['remove_image'], $data['apply_to_group']);

        if (array_key_exists('cost_price', $data)) {
            $data['cost_price'] ??= 0;
        }

        if ($sizeIds) {
            $prefix = rtrim((string) ($data['sku'] ?? ''), '-');
            $prefix = $prefix !== ''
                ? Str::lower($prefix)
                : Str::slug(Product::findOrFail($data['product_id'])->name_en . ' ' . $data['name_en']);

            $rows = Size::whereIn('id', $sizeIds)->orderBy('id')->get()
                ->map(fn($s) => ['size_id' => $s->id, 'sku' => $this->sku($prefix, $s)]);
        } else {
            $rows = collect([['size_id' => $data['size_id'] ?? null, 'sku' => $data['sku']]]);
        }

        $this->guard($rows, $data['product_id'], $data['name_en'], $data['color_id'] ?? null);

        if ($image) {
            $data['image_url'] = $this->images->upload($image, 'variants');
            $data['image_link'] = null;
        }

        $barcode = $rows->count() === 1 ? ($data['barcode'] ?? null) : null;

        return DB::transaction(fn() => $rows->map(fn($row) => Variant::create([
            ...$data,
            ...$row,
            'id' => (string) Str::uuid(),
            'barcode' => $barcode,
        ])));
    }

    public function update(Variant $variant, array $data, ?UploadedFile $image = null): Collection
    {
        $sizeIds = $data['size_ids'] ?? [];
        $removeImage = (bool) ($data['remove_image'] ?? false);
        $applyToGroup = (bool) ($data['apply_to_group'] ?? false);

        // A variant cannot move to another product.
        unset($data['size_ids'], $data['image'], $data['remove_image'], $data['apply_to_group'], $data['product_id']);

        if (array_key_exists('cost_price', $data)) {
            $data['cost_price'] ??= 0;
        }

        if (array_key_exists('sku', $data)) {
            $data['sku'] ??= $variant->sku;
        }

        $name = $data['name_en'] ?? $variant->name_en;
        $colorId = array_key_exists('color_id', $data) ? $data['color_id'] : $variant->color_id;

        $rows = $sizeIds
            ? $this->rowsForEdit($variant, $sizeIds, $data['sku'] ?? $variant->sku)
            : collect([[
                'size_id' => array_key_exists('size_id', $data) ? $data['size_id'] : $variant->size_id,
                'sku' => $data['sku'] ?? $variant->sku,
            ]]);

        $this->guard($rows, $variant->product_id, $name, $colorId, $variant->id);

        $oldImage = $variant->image_url;

        if ($image) {
            $data['image_url'] = $this->images->upload($image, 'variants');
            $data['image_link'] = null;
        } elseif ($removeImage) {
            $data['image_url'] = null;
            $data['image_link'] = null;
        } elseif (! empty($data['image_link'])) {
            $data['image_url'] = null;
        }


        $result = DB::transaction(function () use ($variant, $data, $rows) {
            // Values the new sizes copy from the edited variant.
            $copy = $variant->only(['product_id', 'color_id', 'name_en', 'name_kh', 'price', 'cost_price', 'is_active', 'image_url']);

            $variant->update([...$data, ...$rows->first()]);

            $created = $rows->slice(1)->map(fn($row) => Variant::create([
                ...$copy,
                ...array_diff_key($data, ['barcode' => true]),
                ...$row,
                'id' => (string) Str::uuid(),
            ]));

            return collect([$variant])->concat($created)->values();
        });

        $oldPaths = collect([$oldImage]);

        if ($applyToGroup && (array_key_exists('image_url', $data) || array_key_exists('image_link', $data))) {
            $group = Variant::where('product_id', $variant->product_id)
                ->where('id', '!=', $variant->id)
                ->whereRaw('lower(name_en) = ?', [Str::lower($variant->name_en)])
                ->where('color_id', $variant->color_id)
                ->get();

            $oldPaths = $oldPaths->concat($group->pluck('image_url'));

            $groupUpdate = [];
            if (array_key_exists('image_url', $data)) {
                $groupUpdate['image_url'] = $data['image_url'];
            }
            if (array_key_exists('image_link', $data)) {
                $groupUpdate['image_link'] = $data['image_link'];
            }

            Variant::whereIn('id', $group->pluck('id'))->update($groupUpdate);
        }
        if (array_key_exists('image_url', $data)) {
            $oldPaths->filter()->unique()->each(fn($path) => $this->deleteImageIfUnused($path));
        }

        return $result;
    }

    public function delete(Variant $variant): void
    {
        $path = $variant->image_url;
        $variant->delete();
        $this->deleteImageIfUnused($path);
    }

    /** Sizes can share one file, so delete it only when nothing uses it. */
    private function deleteImageIfUnused(?string $path): void
    {
        if ($path && ! Variant::where('image_url', $path)->exists()) {
            $this->images->delete($path);
        }
    }

    private function sku(string $prefix, Size $size): string
    {
        return ltrim($prefix . '-' . Str::slug($size->name_en), '-');
    }

    private function rowsForEdit(Variant $variant, array $sizeIds, string $sku): Collection
    {
        $sizes = Size::whereIn('id', $sizeIds)->orderBy('id')->get();
        $old = $variant->size;

        // isi-tri-26-m (size M) gives the prefix isi-tri-26
        $suffix = $old ? '-' . Str::slug($old->name_en) : null;
        $hasSuffix = $suffix && Str::endsWith(Str::lower($sku), $suffix);
        $prefix = $hasSuffix ? substr($sku, 0, -strlen($suffix)) : $sku;

        // The edited variant keeps its size if still listed, else takes the first one.
        $current = $sizes->firstWhere('id', $variant->size_id) ?? $sizes->first();

        $currentSku = $current->id != $variant->size_id && ($hasSuffix || ! $old)
            ? $this->sku($prefix, $current)
            : $sku;

        return collect([['size_id' => $current->id, 'sku' => $currentSku]])->concat(
            $sizes->where('id', '!=', $current->id)
                ->map(fn($s) => ['size_id' => $s->id, 'sku' => $this->sku($prefix, $s)])
        )->values();
    }

    /** Rejects duplicate name + color + size, and SKUs that are already used. */
    private function guard(Collection $rows, string $productId, string $name, $colorId, ?string $ignoreId = null): void
    {
        foreach ($rows as $index => $row) {
            $exists = Variant::where('product_id', $productId)
                ->whereRaw('lower(name_en) = ?', [Str::lower($name)])
                ->where('color_id', $colorId)
                ->where('size_id', $row['size_id'])
                // Only the first row can be the variant being edited.
                ->when($index === 0 && $ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
                ->exists();

            if ($exists) {
                $size = $row['size_id'] ? Size::find($row['size_id'])?->name_en : '-';

                throw ValidationException::withMessages([
                    'name_en' => "A variant with this name, color and size ({$size}) already exists.",
                ]);
            }
        }

        $skus = $rows->pluck('sku')->map(fn($s) => Str::lower($s));

        $taken = Variant::whereIn(DB::raw('lower(sku)'), $skus->all())
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->pluck('sku')
            ->merge($skus->duplicates())
            ->unique();

        if ($taken->isNotEmpty()) {
            throw ValidationException::withMessages([
                'sku' => 'SKU already used: ' . $taken->implode(', '),
            ]);
        }
    }
}
