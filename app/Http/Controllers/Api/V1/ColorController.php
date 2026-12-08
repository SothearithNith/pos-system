<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ColorRequest;
use App\Http\Resources\Api\V1\ColorResource;
use App\Models\Color;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ColorController extends Controller
{
    /** Client users can read default colors and their own; nothing else. */
    private function ensureVisible(Request $request, Color $color): void
    {
        $actorClientId = $request->user()->client_id;

        if ($actorClientId && $color->client_id !== null && $color->client_id !== $actorClientId) {
            abort(404);
        }
    }

    /** Client users can only change their own colors, never the default ones. */
    private function ensureManageable(Request $request, Color $color): void
    {
        $this->ensureVisible($request, $color);

        if ($request->user()->client_id && $color->client_id === null) {
            abort(403, 'Default colors can only be managed by the platform.');
        }
    }

    public function index(Request $request)
    {
        $actorClientId = $request->user()->client_id;

        $colors = Color::query()
            ->with('client:id,name_en,name_kh')
            // client users: default colors + their own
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

        return ColorResource::collection($colors)
            ->additional(['message' => 'Color retrieved successfully.']);
    }

    public function store(ColorRequest $request)
    {
        $color = Color::create($request->validated());

        return (new ColorResource($color->load('client:id,name_en,name_kh')))
            ->additional(['message' => 'Color created successfully.'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Color $color)
    {
        $this->ensureVisible($request, $color);

        return (new ColorResource($color->load('client:id,name_en,name_kh')))
            ->additional(['message' => 'Color retrieved successfully with ID ' . $color->id . '.']);
    }

    public function update(ColorRequest $request, Color $color)
    {
        $this->ensureManageable($request, $color);

        $color->update($request->validated());

        return (new ColorResource($color->fresh('client:id,name_en,name_kh')))
            ->additional(['message' => 'Color updated successfully.']);
    }

    public function destroy(Request $request, Color $color): JsonResponse
    {
        $this->ensureManageable($request, $color);

        $color->delete();

        return response()->json(['message' => 'Color deleted successfully.']);
    }

    public function toggleStatus(Request $request, Color $color)
    {
        $this->ensureManageable($request, $color);

        $color->update(['is_active' => ! $color->is_active]);

        return (new ColorResource($color->refresh()->load('client:id,name_en,name_kh')))
            ->additional(['message' => 'Color status updated successfully.']);
    }
}
