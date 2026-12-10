<?php

namespace App\Services;

use App\Models\Purchase;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The product-first lookup used when building a purchase:
 *   1) products  ->  2) variants of one product  ->  3) quantities.
 *
 * One place for the rules, so the web page (PurchaseForm) and the API give the same lists.
 * Only this client's variants that have stock on hand are offered (at the chosen location, when given).
 */
class PurchaseLookup
{
    private function variantModel()
    {
        return (new Purchase)->items()->getRelated()->variant()->getRelated();
    }

    /** Base variant query, or null when the variants cannot be limited to this client. */
    public function variants(int $clientId, ?string $locationId = null): ?Builder
    {
        $model = $this->variantModel();
        $table = $model->getTable();
        $hasProduct = method_exists($model, 'product');
        $ownClient = Schema::hasColumn($table, 'client_id');

        // never list variants when we cannot limit them to this client
        if (! $ownClient && ! $hasProduct) {
            return null;
        }

        // only variants that have stock on hand (adjust the names below if yours differ)
        $stockRelation = collect(['stocks', 'stock', 'inventories'])
            ->first(fn($r) => method_exists($model, $r));
        $stockTable = $stockRelation ? $model->{$stockRelation}()->getRelated()->getTable() : null;
        $stockColumns = $stockTable ? Schema::getColumnListing($stockTable) : [];
        $qtyColumn = collect(['quantity', 'qty', 'on_hand', 'available_qty'])
            ->first(fn($c) => in_array($c, $stockColumns));

        return $model->newQuery()
            ->when($hasProduct, fn($q) => $q->with('product'))
            ->when(
                $stockRelation && $qtyColumn,
                fn($q) => $q->whereHas($stockRelation, function ($s) use ($qtyColumn, $stockColumns, $locationId) {
                    $s->where($qtyColumn, '>', 0);

                    if ($locationId !== null && $locationId !== '' && in_array('location_id', $stockColumns)) {
                        $s->where('location_id', $locationId);
                    }
                })
            )
            ->when(
                $ownClient,
                fn($q) => $q->where($table . '.client_id', $clientId),
                fn($q) => $q->whereHas('product', fn($p) => $p->where('client_id', $clientId))
            );
    }

    /** Step 1: products that still have at least one variant to pick. */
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
            ->orderBy('name_en')->limit($limit)->get();
    }

    /** Step 2: the variants of one product. */
    public function variantsOf(int $clientId, string $productId, ?string $locationId = null): Collection
    {
        $variants = $this->variants($clientId, $locationId);
        $model = $this->variantModel();

        if (! $variants || ! method_exists($model, 'product')) {
            return new Collection;
        }

        return $variants
            ->where($model->getTable() . '.' . $model->product()->getForeignKeyName(), $productId)
            ->orderBy('name_en')->get();
    }
}
