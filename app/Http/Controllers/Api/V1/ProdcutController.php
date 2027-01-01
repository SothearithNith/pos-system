<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ProductRequest;
use App\Http\Resources\Api\V1\ProductResource;
use App\Models\Product;
use App\Models\SerialNumber;
use App\Models\Stock;
use App\Models\Variant;
use App\Services\ImageUploadService;
use App\Services\ProductService;
use Illuminate\Http\Request;

class ProdcutController extends Controller
{
    private const WITH = [
        'client', 'category', 'brand', 'variants.color', 'variants.size',
        'comboItems.variant.product', 'comboItems.variant.color', 'comboItems.variant.size',
    ];

    private function scoped()
    {
        return Product::query()
            ->when(request()->user()->client_id, fn ($q, $id) => $q->where('client_id', $id));
    }

    private function own(Product $product): Product
    {
        $id = request()->user()->client_id;
        abort_if($id && (int) $product->client_id !== (int) $id, 404);

        return $product;
    }

    private function whereStock($query, string $level)
    {
        $stocks = $level === 'low'
            ? Stock::where('min_quantity', '>', 0)->whereColumn('quantity', '<=', 'min_quantity')
            : Stock::where('quantity', '>', 0);
        $ids = Variant::whereIn('id', $stocks->select('variant_id'))->select('product_id');

        $query->where('type', 0);

        return $level === 'low' ? $query->whereIn('id', $ids) : $query->whereNotIn('id', $ids);
    }

    public function index(Request $request)
    {
        $sort = in_array($request->sort, ['name_en', 'base_price', 'created_at'], true) ? $request->sort : 'created_at';

        $db = $this->scoped()
            ->with(self::WITH)
            ->when($request->filled('client_id'), fn ($q) => $q->where('client_id', $request->client_id))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->category_id))
            ->when($request->filled('brand_id'), fn ($q) => $q->where('brand_id', $request->brand_id))
            ->when($request->filled('type'), fn ($q) => $q->where('type', (int) $request->type))
            ->when($request->has('is_active'), fn ($q) => $q->where('is_active', $request->boolean('is_active')))
            ->when(in_array($request->stock, ['low', 'out']), fn ($q) => $this->whereStock($q, $request->stock))
            ->when($request->filled('search'), function ($query) use ($request) {
                $s = '%' . trim($request->search) . '%';
                $query->where(fn ($q) => $q
                    ->where('name_en', 'ilike', $s)
                    ->orWhere('name_kh', 'ilike', $s)
                    ->orWhereHas('variants', fn ($v) => $v->where(fn ($x) => $x
                        ->where('sku', 'ilike', $s)->orWhere('barcode', 'ilike', $s))));
            })
            ->orderBy($sort, $request->dir === 'asc' ? 'asc' : 'desc')
            ->paginate(min(100, max(1, $request->integer('per_page', 10))));

        return ProductResource::collection($db)->additional(['message' => 'Products retrieved successfully.']);
    }

    public function summary()
    {
        return response()->json(['data' => [
            'total' => $this->scoped()->count(),
            'active' => $this->scoped()->where('is_active', true)->count(),
            'inactive' => $this->scoped()->where('is_active', false)->count(),
            'variants' => Variant::whereIn('product_id', $this->scoped()->select('id'))->count(),
            'low' => $this->whereStock($this->scoped(), 'low')->count(),
            'out' => $this->whereStock($this->scoped(), 'out')->count(),
        ]]);
    }

    public function store(ProductRequest $request, ProductService $service)
    {
        $product = $service->save($request->validated());

        return (new ProductResource($product->fresh()->load(self::WITH)))
            ->additional(['message' => 'Product created successfully.'])
            ->response()->setStatusCode(201);
    }

    public function show(Product $product)
    {
        return (new ProductResource($this->own($product)->load(self::WITH)))
            ->additional(['message' => 'Product retrieved successfully.']);
    }

    public function update(ProductRequest $request, Product $product, ProductService $service)
    {
        $service->save($request->validated(), $product);

        return (new ProductResource($product->fresh()->load(self::WITH)))
            ->additional(['message' => 'Product updated successfully.']);
    }

    public function destroy(Product $product, ImageUploadService $images)
    {
        $ids = Variant::where('product_id', $this->own($product)->id)->pluck('id');

        abort_if(
            Stock::whereIn('variant_id', $ids)->where('quantity', '>', 0)->exists()
                || SerialNumber::whereIn('variant_id', $ids)->exists(),
            422,
            'This product has stock or serial numbers. Set it to Inactive instead.'
        );

        $paths = $product->variants()->pluck('image_url')->push($product->image_url)->filter()->unique();
        $product->delete();
        $paths->each(fn ($path) => $images->delete($path));

        return response()->json(['message' => 'Product deleted successfully.']);
    }

    public function toggleStatus(Product $product)
    {
        $this->own($product)->update(['is_active' => ! $product->is_active]);

        return (new ProductResource($product->load(self::WITH)))
            ->additional(['message' => 'Product status updated successfully.']);
    }

    public function bulkStatus(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:100'],
            'ids.*' => ['uuid'],
            'is_active' => ['required', 'boolean'],
        ]);

        // one by one, so each change reaches the activity log
        $products = $this->scoped()->whereIn('id', $data['ids'])->get();
        $products->each->update(['is_active' => $data['is_active']]);

        return response()->json(['message' => 'Product status updated successfully.', 'updated' => $products->count()]);
    }
}
