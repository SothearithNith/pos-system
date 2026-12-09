<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\VariantRequest;
use App\Http\Resources\Api\V1\VariantResource;
use App\Models\Variant;
use App\Services\ImageUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class VariantController extends Controller
{
    public function index(Request $request)
    {
        $variants = Variant::query()
            ->with(['product.client', 'color', 'size',])
            ->when($request->filled('product_id'), fn($q) => $q->where('product_id', $request->product_id))
            ->when($request->filled('color_id'), fn($q) => $q->where('color_id', $request->color_id))
            ->when($request->filled('size_id'), fn($q) => $q->where('size_id', $request->size_id))
            ->when($request->has('is_active'), fn($q) => $q->where('is_active', $request->boolean('is_active')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->search;
                $q->where(function ($q) use ($s) {
                    $q->where('sku', 'like', "%{$s}%")
                        ->orWhere('barcode', 'like', "%{$s}%")
                        ->orWhere('name_en', 'like', "%{$s}%")
                        ->orWhere('name_kh', 'like', "%{$s}%");
                });
            })
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return VariantResource::collection($variants)->additional([
            'message' => 'Variants retrieved successfully.',
        ]);
    }

    public function store(VariantRequest $request, ImageUploadService $imageService): JsonResponse
    {
        // $variant = Variant::create([
        //     'id' => (string) Str::uuid(),
        //     ...$request->validated(),
        // ]);
        $data = $request->validated();

        if ($request->hasFile('image')) {
            $data['image_url'] = $imageService->upload(
                $request->file('image'),
                'variants'
            );
        }

        unset($data['image']);

        $data['id'] = (string) Str::uuid();

        $variant = Variant::create($data);
        return (new VariantResource($variant->load('product')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Variant $variant): VariantResource
    {
        return new VariantResource($variant->load(['product.client', 'color', 'size']))->additional([
            'message' => 'Variant retrieved successfully with associated data.',
        ]);
    }

    public function update(VariantRequest $request, Variant $variant, ImageUploadService $imageService): VariantResource
    {
        // $variant->update($request->validated());
        $data = $request->validated();

        if ($request->hasFile('image')) {
            $newImage = $imageService->upload(
                $request->file('image'),
                'variants'
            );

            $imageService->delete($variant->image_url);

            $data['image_url'] = $newImage;
        }

        unset($data['image']);
        $variant->update($data);
        return new VariantResource($variant->load('product'));
    }

    public function destroy(Variant $variant): JsonResponse
    {
        $variant->delete();

        return response()->json([
            'message' => 'Variant deleted successfully.',
        ]);
    }

    public function toggleStatus(Variant $variant): VariantResource
    {
        $variant->update([
            'is_active' => ! $variant->is_active,
        ]);

        return new VariantResource($variant)->additional([
            'message' => 'Variant status updated successfully.',
        ]);;
    }
}
