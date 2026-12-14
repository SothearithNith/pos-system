<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ProductRequest;
use App\Http\Resources\Api\V1\ProductResource;
use App\Models\Product;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProdcutController extends Controller
{
    public function index(Request $request)
    {
        $db = Product::query()
            ->with([
                'client',
                'category',
                'brand',
                'variants.color',
                'variants.size',
            ])
            ->when($request->filled('client_id'), function ($query) use ($request) {
                $query->where('client_id', $request->client_id);
            })
            ->when($request->filled('category_id'), function ($query) use ($request) {
                $query->where('category_id', $request->category_id);
            })
            ->when($request->filled('brand_id'), function ($query) use ($request) {
                $query->where('brand_id', $request->brand_id);
            })
            ->when($request->has('is_active'), function ($query) use ($request) {
                $query->where('is_active', $request->boolean('is_active'));
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where(function ($q) use ($request) {
                    $q->where('name_en', 'ilike', '%' . $request->search . '%')
                        ->orWhere('name_kh', 'ilike', '%' . $request->search . '%');
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate($request->input('per_page', 10));

        return ProductResource::collection($db)
            ->additional([
                'message' => 'Products retrieved successfully.',
            ]);
    }

    public function store(ProductRequest $request, ImageUploadService $imageService)
    {
        $data = $request->validated();

        if ($request->hasFile('image')) {
            $data['image_url'] = $imageService->upload(
                $request->file('image'),
                'products'
            );
        }

        unset($data['image']);

        $data['id'] = (string) Str::uuid();

        $product = Product::create($data);

        $product->load([
            'client',
            'category',
            'brand',
            'variants.color',
            'variants.size',
        ]);

        return (new ProductResource($product))
            ->additional([
                'message' => 'Product created successfully.',
            ]);
    }

    public function show(Product $product)
    {
        $product->load([
            'client',
            'category',
            'brand',
            'variants.color',
            'variants.size',
        ]);

        return (new ProductResource($product))
            ->additional([
                'message' => 'Product retrieved successfully.',
            ]);
    }

    public function update(
        ProductRequest $request,
        Product $product,
        ImageUploadService $imageService
    ) {
        $data = $request->validated();

        if ($request->hasFile('image')) {
            $newImage = $imageService->upload(
                $request->file('image'),
                'products'
            );

            $imageService->delete($product->image_url);

            $data['image_url'] = $newImage;
        }

        // The client cannot change after creation.
        unset($data['image'], $data['client_id']);

        $product->update($data);

        $product->load([
            'client',
            'category',
            'brand',
            'variants.color',
            'variants.size',
        ]);

        return (new ProductResource($product))
            ->additional([
                'message' => 'Product updated successfully.',
            ]);
    }

    public function destroy(Product $product, ImageUploadService $imageService)
    {
        // Read the paths first: deleting the product also removes its variants.
        $paths = $product->variants()->pluck('image_url')
            ->push($product->image_url)
            ->filter()
            ->unique();

        $product->delete();

        $paths->each(fn($path) => $imageService->delete($path));

        return response()->json([
            'message' => 'Product deleted successfully.',
        ]);
    }

    public function toggleStatus(Product $product)
    {
        $product->update([
            'is_active' => ! $product->is_active,
        ]);

        $product->load([
            'client',
            'category',
            'brand',
            'variants.color',
            'variants.size',
        ]);

        return (new ProductResource($product))
            ->additional([
                'message' => 'Product status updated successfully.',
            ]);
    }
}
