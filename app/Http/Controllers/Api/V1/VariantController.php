<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\VariantRequest;
use App\Http\Resources\Api\V1\VariantResource;
use App\Models\Variant;
use App\Services\VariantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VariantController extends Controller
{
    public function index(Request $request)
    {
        $variants = Variant::query()
            ->with(['product.client', 'color', 'size'])
            ->when($request->filled('product_id'), fn($q) => $q->where('product_id', $request->product_id))
            ->when($request->filled('color_id'), fn($q) => $q->where('color_id', $request->color_id))
            ->when($request->filled('size_id'), fn($q) => $q->where('size_id', $request->size_id))
            ->when($request->has('is_active'), fn($q) => $q->where('is_active', $request->boolean('is_active')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->search;
                $q->where(function ($q) use ($s) {
                    $q->where('sku', 'ilike', "%{$s}%")
                        ->orWhere('barcode', 'ilike', "%{$s}%")
                        ->orWhere('name_en', 'ilike', "%{$s}%")
                        ->orWhere('name_kh', 'ilike', "%{$s}%");
                });
            })
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return VariantResource::collection($variants)->additional([
            'message' => 'Variants retrieved successfully.',
        ]);
    }

    public function store(VariantRequest $request, VariantService $service): JsonResponse
    {
        $variants = $service->create($request->validated(), $request->file('image'));
        $variants->each->load(['product', 'color', 'size']);

        // size_ids returns a list, otherwise one object as before.
        $resource = $request->filled('size_ids')
            ? VariantResource::collection($variants)
            : new VariantResource($variants->first());

        return $resource
            ->additional(['message' => 'Variant created successfully.'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Variant $variant)
    {
        return (new VariantResource($variant->load(['product.client', 'color', 'size'])))->additional([
            'message' => 'Variant retrieved successfully with associated data.',
        ]);
    }

    public function update(VariantRequest $request, Variant $variant, VariantService $service)
    {
        $variants = $service->update($variant, $request->validated(), $request->file('image'));
        $variants->each->load(['product', 'color', 'size']);

        $resource = $request->filled('size_ids')
            ? VariantResource::collection($variants)
            : new VariantResource($variants->first());

        return $resource->additional(['message' => 'Variant updated successfully.']);
    }

    public function destroy(Variant $variant, VariantService $service): JsonResponse
    {
        $service->delete($variant);

        return response()->json([
            'message' => 'Variant deleted successfully.',
        ]);
    }

    public function toggleStatus(Variant $variant)
    {
        $variant->update(['is_active' => ! $variant->is_active]);

        return (new VariantResource($variant))->additional([
            'message' => 'Variant status updated successfully.',
        ]);
    }
}
