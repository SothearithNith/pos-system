<?php

namespace App\Services;

use App\Models\Purchase;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PurchaseLookup
{
    private function variantModel()
    {
        return (new Purchase)->items()->getRelated()->variant()->getRelated();
    }

    /** All active standard product variants for this client (including out-of-stock for restocking). */
    public function variants(int $clientId, ?string $locationId = null): ?Builder
    {
        $model = $this->variantModel();
        $table = $model->getTable();
        $hasProduct = method_exists($model, 'product');
        $ownClient = Schema::hasColumn($table, 'client_id');

        if (! $ownClient && ! $hasProduct) {
            return null;
        }

        return $model->newQuery()
            ->when($hasProduct, fn($q) => $q->with('product'))
            ->where("$table.is_active", true)
            ->whereHas('product', fn($p) => $p
                ->where('client_id', $clientId)
                ->where('is_active', true)
                ->where(fn($t) => $t->whereNull('type')->orWhere('type', 0)))
            ->when($ownClient, fn($q) => $q->where("$table.client_id", $clientId));
    }

    /** Step 1: standard products that have at least one active variant. */
    public function products(int $clientId, ?string $locationId = null, string $term = '', int $limit = 30): Collection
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

    /** Step 2: active variants of one product (with optional SKU/name/barcode filter). */
    public function variantsOf(int $clientId, string $productId, ?string $locationId = null, string $term = ''): Collection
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
}
