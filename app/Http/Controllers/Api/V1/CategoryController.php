<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CategoryRequest;
use App\Http\Resources\Api\V1\CategoryResource;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $db = Category::query()
            ->with(['client', 'parent', 'children'])
            ->when($request->filled('client_id'), function ($query) use ($request) {
                $query->where('client_id', $request->client_id);
            })
            ->when($request->filled('parent_id'), function ($query) use ($request) {
                $query->where('parent_id', $request->parent_id);
            })
            ->when($request->boolean('root_only'), function ($query) {
                $query->whereNull('parent_id');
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
            ->orderBy('id', 'desc')
            ->paginate($request->input('per_page', 10));

        return CategoryResource::collection($db)
            ->additional([
                'message' => 'Categories retrieved successfully.',
            ]);
    }

    public function store(CategoryRequest $request)
    {
        $data = Category::create($request->validated());

        $data->load(['client', 'parent', 'children']);

        return (new CategoryResource($data))
            ->additional([
                'message' => 'Category created successfully.',
            ]);
    }

    public function show(Category $category)
    {
        $category->load(['client', 'parent', 'children']);

        return (new CategoryResource($category))
            ->additional([
                'message' => 'Category retrieved successfully.',
            ]);
    }

    public function update(CategoryRequest $request, Category $category)
    {
        $category->update($request->validated());

        $category->load(['client', 'parent', 'children']);

        return (new CategoryResource($category))
            ->additional([
                'message' => 'Category updated successfully.',
            ]);
    }

    public function destroy(Category $category)
    {
        $category->delete();

        return response()->json([
            'message' => 'Category deleted successfully.',
        ]);
    }

    public function toggleStatus(Category $category)
    {
        $category->update([
            'is_active' => ! $category->is_active,
        ]);

        $category->load(['client', 'parent', 'children']);

        return (new CategoryResource($category))
            ->additional([
                'message' => 'Category status updated successfully.',
            ]);
    }
}
