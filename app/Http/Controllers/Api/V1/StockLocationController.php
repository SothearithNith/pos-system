<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StockLocationRequest;
use App\Http\Resources\Api\V1\StockLocationResource;
use App\Models\StockLocation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockLocationController extends Controller
{
    private function ensureInScope(Request $request, StockLocation $location): void
    {
        $actorClientId = $request->user()->client_id;

        if ($actorClientId && $location->client_id !== $actorClientId) {
            abort(404);
        }
    }

    public function index(Request $request)
    {
        $actorClientId = $request->user()->client_id;

        $db = StockLocation::query()
            ->with('branch')
            ->when($actorClientId, fn($q) => $q->where('client_id', $actorClientId))
            ->when(
                ! $actorClientId && $request->filled('client_id'),
                fn($q) => $q->where('client_id', $request->client_id)
            )
            ->when(
                $request->filled('branch_id'),
                fn($q) => $q->where('branch_id', $request->branch_id)
            )
            ->when(
                $request->has('is_active'),
                fn($q) => $q->where('is_active', $request->boolean('is_active'))
            )
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->search . '%';
                $q->where(fn($w) => $w
                    ->where('name_en', 'ilike', $term)
                    ->orWhere('name_kh', 'ilike', $term)
                    ->orWhere('code', 'ilike', $term));
            })
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 10));

        return StockLocationResource::collection($db)
            ->additional(['message' => 'Stock locations retrieved successfully.']);
    }

    public function show(Request $request, StockLocation $stock_location)
    {
        $this->ensureInScope($request, $stock_location);

        return (new StockLocationResource($stock_location->load('branch')))
            ->additional(['message' => 'Stock location retrieved successfully.']);
    }

    public function store(StockLocationRequest $request)
    {
        $data = $request->validated();

        $location = DB::transaction(function () use ($data) {
            if (! empty($data['is_default'])) {
                StockLocation::where('client_id', $data['client_id'])
                    ->update(['is_default' => false]);
            }

            return StockLocation::create($data);
        });

        return (new StockLocationResource($location->load('branch')))
            ->additional(['message' => 'Stock location created successfully.'])
            ->response()
            ->setStatusCode(201);
    }

    public function update(StockLocationRequest $request, StockLocation $stock_location)
    {
        $this->ensureInScope($request, $stock_location);

        $data = $request->validated();

        DB::transaction(function () use ($stock_location, $data) {
            if (! empty($data['is_default'])) {
                StockLocation::where('client_id', $stock_location->client_id)
                    ->where('id', '!=', $stock_location->id)
                    ->update(['is_default' => false]);
            }

            $stock_location->update($data);
        });

        return (new StockLocationResource($stock_location->fresh('branch')))
            ->additional(['message' => 'Stock location updated successfully.']);
    }

    public function toggleStatus(Request $request, StockLocation $stock_location)
    {
        $this->ensureInScope($request, $stock_location);

        if ($stock_location->is_active && $stock_location->is_default) {
            return response()->json([
                'message' => 'The default location cannot be deactivated. Set another default first.',
            ], 422);
        }

        $stock_location->update(['is_active' => ! $stock_location->is_active]);

        $status = $stock_location->is_active ? 'activated' : 'deactivated';

        return (new StockLocationResource($stock_location->load('branch')))
            ->additional(['message' => "Stock location {$status} successfully."]);
    }

    public function destroy(Request $request, StockLocation $stock_location): JsonResponse
    {
        $this->ensureInScope($request, $stock_location);

        $inUse = DB::table('stocks')->where('location_id', $stock_location->id)->exists()
            || DB::table('stock_movements')->where('location_id', $stock_location->id)->exists()
            || DB::table('stock_adjustments')->where('location_id', $stock_location->id)->exists()
            || DB::table('users')->where('default_location_id', $stock_location->id)->exists();

        if ($inUse) {
            return response()->json([
                'message' => 'This location is in use. Deactivate it instead of deleting.',
            ], 422);
        }

        $stock_location->delete();

        return response()->json(['message' => 'Stock location deleted successfully.']);
    }
}
