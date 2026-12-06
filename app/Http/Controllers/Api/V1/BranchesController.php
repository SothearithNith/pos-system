<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\BranchesRequest;
use App\Http\Resources\Api\V1\BranchesResource;
use App\Models\Branch;
use App\Models\StockLocation;
use App\Services\ImageUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BranchesController extends Controller
{
    public function locationOptions(Request $request): JsonResponse
    {
        $clientId = $request->user()->client_id ?: $request->input('client_id');

        abort_if(! $clientId, 422, 'client_id is required.');

        $mapLocation = fn($l) => [
            'id' => $l->id,
            'code' => $l->code,
            'name_en' => $l->name_en,
            'name_kh' => $l->name_kh,
            'is_default' => $l->is_default,
        ];

        $branches = Branch::query()
            ->where('client_id', $clientId)
            ->where('is_active', true)
            ->with(['stockLocations' => fn($q) => $q->where('is_active', true)->orderBy('name_en')])
            ->orderBy('name_en')
            ->get();

        $noBranch = StockLocation::query()
            ->where('client_id', $clientId)
            ->whereNull('branch_id')
            ->where('is_active', true)
            ->orderBy('name_en')
            ->get();

        return response()->json([
            'data' => $branches->map(fn($b) => [
                'id' => $b->id,
                'name_en' => $b->name_en,
                'name_kh' => $b->name_kh,
                'locations' => $b->stockLocations->map($mapLocation)->values(),
            ])->values(),
            'no_branch_locations' => $noBranch->map($mapLocation)->values(),
            'message' => 'Branch locations retrieved successfully.',
        ]);
    }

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

        $branch = DB::transaction(function () use ($data) {
            $branch = Branch::create($data);

            // Every branch must have a default stock location
            $branch->stockLocations()->create([
                'client_id'  => $branch->client_id,
                'code' =>$branch->abbreviation . '-MAIN',
                'name_en' => $branch->name_en . ' Main Stock',
                'name_kh'    => 'ស្តុកចម្បង',
                'is_default' => true,
                'is_active'  => true,
                'created_by' => $branch->created_by,
            ]);

            return $branch;
        });

        $branch->load(['createdBy.roles', 'client', 'stockLocations']);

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
