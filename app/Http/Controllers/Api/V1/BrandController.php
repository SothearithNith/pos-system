<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\BrandRequest;
use App\Http\Resources\Api\V1\BrandResource;
use App\Models\Brand;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;

class BrandController extends Controller
{
    public function index(Request $request)
    {
        $db = Brand::query()
            ->with('client')
            ->when($request->has('is_active'), function ($query) use ($request) {
                $query->where('is_active', $request->boolean('is_active'));
            })
            ->orderBy('id', 'desc')
            ->paginate($request->input('per_page', 10));

        return BrandResource::collection($db)
            ->additional([
                'message' => 'Brand retrieved successfully.',
            ]);
    }

    public function store(BrandRequest $request, ImageUploadService $img)
    {
        $data = $request->validated();

        if ($request->hasFile('logo')) {
            $data['logo'] = $img->upload(
                $request->file('logo'),
                'brands/logos'
            );
        }

        unset($data['remove_logo']);

        $brand = Brand::create($data);

        $brand->load('client');

        return (new BrandResource($brand))->additional([
            'message' => 'Brand created successfully.',
        ]);
    }

    public function show(Brand $brand)
    {
        $brand->load('client');

        return (new BrandResource($brand))->additional([
            'message' => 'Brand retrieved successfully.',
        ]);
    }

    public function update(
        BrandRequest $request,
        Brand $brand,
        ImageUploadService $img
    ) {
        $data = $request->validated();

        $oldLogo = null;

        if ($request->hasFile('logo')) {
            $oldLogo = $brand->logo;

            $data['logo'] = $img->upload(
                $request->file('logo'),
                'brands/logos'
            );

            // Uploaded image takes priority.
            $data['logo_url'] = null;
        } elseif ($request->boolean('remove_logo')) {
            $oldLogo = $brand->logo;

            $data['logo'] = null;
            $data['logo_url'] = null;
        }

        unset($data['remove_logo']);

        $brand->update($data);

        if ($oldLogo) {
            $img->delete($oldLogo);
        }

        $brand->load('client');

        return (new BrandResource($brand))->additional([
            'message' => 'Brand updated successfully.',
        ]);
    }

    public function destroy(Brand $brand, ImageUploadService $imageService)
    {
        $logo = $brand->logo;

        $brand->delete();

        if ($logo) {
            $imageService->delete($logo);
        }

        return response()->json([
            'message' => 'Brand deleted successfully.',
        ]);
    }

    public function toggleStatus(Brand $brand)
    {
        $brand->update([
            'is_active' => !$brand->is_active,
        ]);

        $status = $brand->is_active ? 'activated' : 'deactivated';

        $brand->load('client');

        return (new BrandResource($brand))->additional([
            'message' => "Brand {$status} successfully.",
        ]);
    }
}
