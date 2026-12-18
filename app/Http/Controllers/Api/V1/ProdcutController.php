<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ProductRequest;
use App\Http\Resources\Api\V1\ProductResource;
use App\Models\Product;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProdcutController extends Controller
{
    private const WITH = [
        'client',
        'category',
        'brand',
        'variants.color',
        'variants.size',
        'comboItems.variant.product',
    ];

    public function index(Request $request)
    {
        $db = Product::query()
            ->with(self::WITH)
            ->when($request->filled('client_id'), fn($q) => $q->where('client_id', $request->client_id))
            ->when($request->filled('category_id'), fn($q) => $q->where('category_id', $request->category_id))
            ->when($request->filled('brand_id'), fn($q) => $q->where('brand_id', $request->brand_id))
            ->when($request->filled('type'), fn($q) => $q->where('type', (int) $request->type))
            ->when($request->has('is_active'), fn($q) => $q->where('is_active', $request->boolean('is_active')))
            ->when($request->filled('search'), function ($query) use ($request) {
                $s = '%' . trim($request->search) . '%';
                $query->where(fn($q) => $q
                    ->where('name_en', 'ilike', $s)
                    ->orWhere('name_kh', 'ilike', $s));
            })
            ->orderByDesc('created_at')
            ->paginate($request->integer('per_page', 10));

        return ProductResource::collection($db)
            ->additional(['message' => 'Products retrieved successfully.']);
    }

    public function store(ProductRequest $request, ImageUploadService $imageService)
    {
        $data = $request->validated();
        $comboItems = $data['combo_items'] ?? [];
        $uploadedPath = null;

        unset($data['image'], $data['remove_image'], $data['combo_items']);

        try {
            if ($request->hasFile('image')) {
                $uploadedPath = $imageService->upload($request->file('image'), 'products');
                $data['image_url'] = $uploadedPath;
                $data['image_link'] = null;
            }

            $product = DB::transaction(function () use ($data, $comboItems) {
                $product = Product::create([
                    ...$data,
                    'id' => (string) Str::uuid(),
                    'type' => (int) ($data['type'] ?? 0),
                ]);

                if ((int) $product->type === 2 && $comboItems) {
                    $product->comboItems()->createMany($comboItems);
                }

                return $product;
            });
        } catch (\Throwable $e) {
            if ($uploadedPath) {
                $imageService->delete($uploadedPath);
            }

            throw $e;
        }

        return (new ProductResource($product->load(self::WITH)))
            ->additional(['message' => 'Product created successfully.'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Product $product)
    {
        return (new ProductResource($product->load(self::WITH)))
            ->additional(['message' => 'Product retrieved successfully.']);
    }

    public function update(
        ProductRequest $request,
        Product $product,
        ImageUploadService $imageService
    ) {
        $data = $request->validated();
        $comboItems = $data['combo_items'] ?? null;
        $removeImage = (bool) ($data['remove_image'] ?? false);
        $uploadedPath = null;
        $oldImageToDelete = null;

        unset($data['image'], $data['remove_image'], $data['client_id'], $data['combo_items']);

        try {
            if ($request->hasFile('image')) {
                $uploadedPath = $imageService->upload($request->file('image'), 'products');
                $oldImageToDelete = $product->image_url;
                $data['image_url'] = $uploadedPath;
                $data['image_link'] = null;
            } elseif ($removeImage) {
                $oldImageToDelete = $product->image_url;
                $data['image_url'] = null;
                $data['image_link'] = null;
            } elseif (! empty($data['image_link'])) {
                $oldImageToDelete = $product->image_url;
                $data['image_url'] = null;
            }

            DB::transaction(function () use ($product, $data, $comboItems) {
                $product->update($data);

                if ((int) $product->type !== 2) {
                    $product->comboItems()->delete();
                } elseif (is_array($comboItems)) {
                    $product->comboItems()->delete();
                    $product->comboItems()->createMany($comboItems);
                }
            });

            if ($oldImageToDelete) {
                $imageService->delete($oldImageToDelete);
            }
        } catch (\Throwable $e) {
            if ($uploadedPath) {
                $imageService->delete($uploadedPath);
            }

            throw $e;
        }

        return (new ProductResource($product->fresh()->load(self::WITH)))
            ->additional(['message' => 'Product updated successfully.']);
    }

    public function destroy(Product $product, ImageUploadService $imageService)
    {
        $paths = $product->variants()->pluck('image_url')
            ->push($product->image_url)
            ->filter()
            ->unique();

        $product->delete();

        $paths->each(fn($path) => $imageService->delete($path));

        return response()->json(['message' => 'Product deleted successfully.']);
    }

    public function toggleStatus(Product $product)
    {
        $product->update(['is_active' => ! $product->is_active]);

        return (new ProductResource($product->load(self::WITH)))
            ->additional(['message' => 'Product status updated successfully.']);
    }
}
