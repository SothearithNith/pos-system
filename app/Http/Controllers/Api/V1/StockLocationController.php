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
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    /** POST /stock-locations */
    public function store(StockLocationRequest $request)
    {
        $data = $request->validated();

        $location = DB::transaction(function () use ($data) {
            // only one default location per client
            if (! empty($data['is_default'])) {
                StockLocation::where('client_id', $data['client_id'])->update(['is_default' => false]);
            }

            return StockLocation::create($data);
        });

        return (new StockLocationResource($location->load('branch')))
            ->additional(['message' => 'Stock location created successfully.'])
            ->response()
            ->setStatusCode(201);
    }

    /** PUT|PATCH /stock-locations/{id} */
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

    /** DELETE /stock-locations/{id} */
    public function destroy(Request $request, StockLocation $stock_location): JsonResponse
    {
        $this->ensureInScope($request, $stock_location);

        // stock_movements and stock_adjustments use restrictOnDelete, so a used location cannot be deleted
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
