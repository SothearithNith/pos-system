<?php

namespace App\Services;

use App\Models\Stock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StockLookup
{
    private function variantModel()
    {
        return (new Stock)->variant()->getRelated();
    }

    /** Standard product variants of this client with no stock row yet at the location. */
    public function variants(int $clientId, ?string $locationId): ?Builder
    {
        if ($locationId === null || $locationId === '') {
            return null;
        }

        $model = $this->variantModel();
        $ownClient = Schema::hasColumn($model->getTable(), 'client_id');

        $taken = Stock::withoutGlobalScopes()
            ->where('location_id', $locationId)
            ->pluck('variant_id');

        return $model->newQuery()
            ->with('product')
            ->whereNotIn($model->getQualifiedKeyName(), $taken)
            ->whereHas('product', fn($p) => $p
                ->where('client_id', $clientId)
                ->where(fn($t) => $t->whereNull('type')->orWhere('type', 0)))
            ->when($ownClient, fn($q) => $q->where($model->getTable() . '.client_id', $clientId));
    }

    /** Step 1: products that still have at least one variant to pick. */
    public function products(int $clientId, ?string $locationId, string $term = '', int $limit = 30): Collection
    {
        $variants = $this->variants($clientId, $locationId);
        $model = $this->variantModel();

        if (! $variants || ! method_exists($model, 'product')) {
            return new Collection;
        }

        $relation = $model->product();
        $product = $relation->getRelated();
        $term = trim($term);
        $like = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        return $product->newQuery()
            ->whereIn(
                $product->getQualifiedKeyName(),
                $variants->select($model->getTable() . '.' . $relation->getForeignKeyName())
            )
            ->when($term !== '', fn($q) => $q->where(fn($w) => $w
                ->where('name_en', $like, "%{$term}%")
                ->orWhere('name_kh', $like, "%{$term}%")))
            ->orderBy('name_en')
            ->limit($limit)
            ->get();
    }

    /** Step 2: the variants of one product (with optional SKU/name/barcode filter). */
    public function variantsOf(int $clientId, string $productId, ?string $locationId, string $term = ''): Collection
    {
        $variants = $this->variants($clientId, $locationId);
        $model = $this->variantModel();

        if (! $variants || ! method_exists($model, 'product')) {
            return new Collection;
        }

        $term = trim($term);
        $like = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        return $variants
            ->where($model->getTable() . '.' . $model->product()->getForeignKeyName(), $productId)
            ->when($term !== '', fn($q) => $q->where(fn($w) => $w
                ->where('name_en', $like, "%{$term}%")
                ->orWhere('sku', $like, "%{$term}%")
                ->orWhere('barcode', $like, "%{$term}%")))
            ->orderBy('name_en')
            ->get();
    }

    /** Sort stock rows by product name, then product, then variant name. */
    public function orderByProduct(Builder $stocks): Builder
    {
        $stock = new Stock;
        $variant = $stock->variant();
        $model = $variant->getRelated();
        $table = $model->getTable();
        $product = $model->product()->getRelated();

        $productKey = $model->newQuery()
            ->select($table . '.' . $model->product()->getForeignKeyName())
            ->whereColumn($table . '.' . $model->getKeyName(), $stock->getTable() . '.' . $variant->getForeignKeyName())
            ->limit(1);

        $productName = $product->newQuery()
            ->select('name_en')
            ->whereIn($product->getQualifiedKeyName(), $productKey)
            ->limit(1);

        $variantName = $model->newQuery()
            ->select($table . '.name_en')
            ->whereColumn($table . '.' . $model->getKeyName(), $stock->getTable() . '.' . $variant->getForeignKeyName())
            ->limit(1);

        return $stocks->orderBy($productName)->orderBy($productKey)->orderBy($variantName);
    }
}
