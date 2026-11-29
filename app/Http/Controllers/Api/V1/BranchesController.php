<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\BranchesRequest;
use App\Http\Resources\Api\V1\BranchesResource;
use App\Models\Branch;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;

class BranchesController extends Controller
{
    public function index(Request $request)
    {
        $db = Branch::query()
            ->with(['createdBy.roles', 'client'])
            ->when($request->has('is_active'), function ($query) use ($request) {
                $query->where('is_active', $request->boolean('is_active'));
            })
            ->orderBy('id', 'desc')
            ->paginate($request->input('per_page', 10));

        return BranchesResource::collection($db)
            ->additional([
                'message' => 'Branches retrieved successfully.',
            ]);
    }

    public function show(Branch $branch)
    {
        $branch->load(['client', 'createdBy.roles']);

        return (new BranchesResource($branch))->additional([
            'messages' => 'Branches retrieved successfully with' . $branch->id . ' .'
        ]);
    }

    public function toggleStatus(Branch $branch)
    {
        $branch->update([
            'is_active' => !$branch->is_active,
        ]);

        $status = $branch->is_active ? 'activated' : 'deactivated';

        $branch->load(['createdBy.roles', 'client']);

        return (new BranchesResource($branch))
            ->additional([
                'message' => "Branches {$status} successfully.",
            ]);
    }

    public function store(
        BranchesRequest $request,
        ImageUploadService $imageService
    ) {
        $data = $request->validated();

        if ($request->hasFile('logo')) {
            $data['logo'] = $imageService->upload(
                $request->file('logo'),
                'clients/branches/logos'
            );
        }

        $branch = Branch::create($data);

        $branch->load(['createdBy.roles', 'client']);

        return (new BranchesResource($branch))->additional([
            'message' => 'Branch created successfully.',
        ]);
    }
    public function update(
        BranchesRequest $request,
        Branch $branch,
        ImageUploadService $imageService
    ) {
        $data = $request->validated();
        $oldLogo = null;

        if ($request->hasFile('logo')) {
            $oldLogo = $branch->logo;
            $data['logo'] = $imageService->upload(
                $request->file('logo'),
                'clients/branches/logos'
            );
        } elseif ($request->boolean('remove_logo')) {
            $oldLogo = $branch->logo;
            $data['logo'] = null;
        }

        unset($data['remove_logo']);

        $branch->update($data);

        // Delete the old file only after the DB update succeeded
        if ($oldLogo) {
            $imageService->delete($oldLogo);
        }

        $branch->load(['createdBy.roles', 'client']);

        return (new BranchesResource($branch))->additional([
            'message' => 'Branch updated successfully.',
        ]);
    }

    public function destroy(Branch $branch, ImageUploadService $imageService)
    {
        $logo = $branch->logo;

        $branch->delete();

        if ($logo) {
            $imageService->delete($logo);
        }

        return response()->json([
            'message' => 'Branch deleted successfully.',
        ]);
    }
}
