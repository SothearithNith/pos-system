<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SupplierRequest;
use App\Http\Resources\Api\V1\SupplierResource;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SupplierController extends Controller
{
    /** Client users can only see/manage suppliers of their own client. */
    private function ensureInScope(Request $request, Supplier $supplier): void
    {
        $actorClientId = $request->user()->client_id;

        if ($actorClientId && (int) $supplier->client_id !== (int) $actorClientId) {
            abort(404);
        }
    }

    /**
     * GET /suppliers
     * Filters: client_id (master only), is_active, search, per_page
     */
    public function index(Request $request)
    {
        $actorClientId = $request->user()->client_id;

        $db = Supplier::query()
            ->with('client:id,name_en,name_kh')
            ->when($actorClientId, fn($q) => $q->where('client_id', $actorClientId))
            ->when(
                ! $actorClientId && $request->filled('client_id'),
                fn($q) => $q->where('client_id', $request->client_id)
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
                    ->orWhere('code', 'ilike', $term)
                    ->orWhere('contact_person', 'ilike', $term)
                    ->orWhere('phone', 'ilike', $term));
            })
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 10));

        return SupplierResource::collection($db)
            ->additional(['message' => 'Suppliers retrieved successfully.']);
    }

    /** GET /suppliers/{supplier} */
    public function show(Request $request, Supplier $supplier)
    {
        $this->ensureInScope($request, $supplier);

        return (new SupplierResource($supplier->load('client:id,name_en,name_kh')))
            ->additional(['message' => 'Supplier retrieved successfully.']);
    }

    /** POST /suppliers */
    public function store(SupplierRequest $request)
    {
        $supplier = Supplier::create($request->validated());

        return (new SupplierResource($supplier->load('client:id,name_en,name_kh')))
            ->additional(['message' => 'Supplier created successfully.'])
            ->response()
            ->setStatusCode(201);
    }

    /** PUT|PATCH /suppliers/{supplier} */
    public function update(SupplierRequest $request, Supplier $supplier)
    {
        $this->ensureInScope($request, $supplier);

        $supplier->update($request->validated());

        return (new SupplierResource($supplier->fresh('client:id,name_en,name_kh')))
            ->additional(['message' => 'Supplier updated successfully.']);
    }

    /** PATCH /suppliers/{supplier}/toggle-status */
    public function toggleStatus(Request $request, Supplier $supplier)
    {
        $this->ensureInScope($request, $supplier);

        $supplier->update(['is_active' => ! $supplier->is_active]);

        $status = $supplier->is_active ? 'activated' : 'deactivated';

        return (new SupplierResource($supplier->load('client:id,name_en,name_kh')))
            ->additional(['message' => "Supplier {$status} successfully."]);
    }

    /** DELETE /suppliers/{supplier} */
    public function destroy(Request $request, Supplier $supplier): JsonResponse
    {
        $this->ensureInScope($request, $supplier);

        // a supplier with purchases must be kept for history
        $inUse = Schema::hasTable('purchases')
            && DB::table('purchases')->where('supplier_id', $supplier->id)->exists();

        if ($inUse) {
            return response()->json([
                'message' => 'This supplier has purchases. Deactivate it instead of deleting.',
            ], 422);
        }

        $supplier->delete();

        return response()->json(['message' => 'Supplier deleted successfully.']);
    }
}
