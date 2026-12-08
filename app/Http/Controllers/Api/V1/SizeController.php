<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SizeRequest;
use App\Http\Resources\Api\V1\SizeResource;
use App\Models\Size;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SizeController extends Controller
{
    /** Client users can read default sizes and their own; nothing else. */
    private function ensureVisible(Request $request, Size $size): void
    {
        $actorClientId = $request->user()->client_id;

        if ($actorClientId && $size->client_id !== null && $size->client_id !== $actorClientId) {
            abort(404);
        }
    }

    /** Client users can only change their own sizes, never the default ones. */
    private function ensureManageable(Request $request, Size $size): void
    {
        $this->ensureVisible($request, $size);

        if ($request->user()->client_id && $size->client_id === null) {
            abort(403, 'Default sizes can only be managed by the platform.');
        }
    }

    public function index(Request $request)
    {
        $actorClientId = $request->user()->client_id;

        $sizes = Size::query()
            ->with('client:id,name_en,name_kh')
            // client users: default sizes + their own
            ->when($actorClientId, fn($q) => $q->where(
                fn($w) => $w->where('client_id', $actorClientId)->orWhereNull('client_id')
            ))
            // platform users: optional filters
            ->when(! $actorClientId && $request->filled('client_id'), fn($q) => $q->where('client_id', $request->client_id))
            ->when($request->boolean('only_default'), fn($q) => $q->whereNull('client_id'))
            ->when($request->has('is_active'), fn($q) => $q->where('is_active', $request->boolean('is_active')))
            ->orderByRaw('client_id is not null')
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 10));

        return SizeResource::collection($sizes)
            ->additional(['message' => 'Size retrieved successfully.']);
    }

    public function store(SizeRequest $request)
    {
        $size = Size::create($request->validated());

        return (new SizeResource($size->load('client:id,name_en,name_kh')))
            ->additional(['message' => 'Size created successfully.'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Size $size)
    {
        $this->ensureVisible($request, $size);

        return (new SizeResource($size->load('client:id,name_en,name_kh')))
            ->additional(['message' => 'Size retrieved successfully with ID ' . $size->id . '.']);
    }

    public function update(SizeRequest $request, Size $size)
    {
        $this->ensureManageable($request, $size);

        $size->update($request->validated());

        return (new SizeResource($size->fresh('client:id,name_en,name_kh')))
            ->additional(['message' => 'Size updated successfully.']);
    }

    public function destroy(Request $request, Size $size): JsonResponse
    {
        $this->ensureManageable($request, $size);

        $size->delete();

        return response()->json(['message' => 'Size deleted successfully.']);
    }

    public function toggleStatus(Request $request, Size $size)
    {
        $this->ensureManageable($request, $size);

        $size->update(['is_active' => ! $size->is_active]);

        return (new SizeResource($size->refresh()->load('client:id,name_en,name_kh')))
            ->additional(['message' => 'Size status updated successfully.']);
    }
}
