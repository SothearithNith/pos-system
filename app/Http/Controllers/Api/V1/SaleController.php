<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SaleRequest;
use App\Http\Resources\Api\V1\SaleResource;
use App\Models\Sale;
use App\Services\SaleService;
use App\Support\Rules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    private const WITH = ['customer', 'items', 'payments.paymentMethod'];

    public function __construct(private SaleService $service) {}

    private function present(Sale $sale): SaleResource
    {
        $sale->load(self::WITH)->setRelation('movements', $sale->stockMovements());

        return new SaleResource($sale);
    }

    public function index(Request $request)
    {
        $like = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        $sales = Sale::query()
            ->with('customer')
            ->withCount('items')
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
            ->when($request->filled('payment_status'), fn($q) => $q->where('payment_status', $request->payment_status))
            ->when($request->filled('customer_id'), fn($q) => $q->where('customer_id', $request->customer_id))
            ->when($request->filled('location_id'), fn($q) => $q->where('location_id', $request->location_id))
            ->when($request->filled('cash_shift_id'), fn($q) => $q->where('cash_shift_id', $request->cash_shift_id))
            ->when($request->filled('created_by'), fn($q) => $q->where('created_by', $request->created_by))
            ->when($request->filled('from'), fn($q) => $q->whereDate('sold_at', '>=', $request->from))
            ->when($request->filled('to'), fn($q) => $q->whereDate('sold_at', '<=', $request->to))
            ->when($request->filled('search'), fn($q) => $q->where('invoice_no', $like, '%' . trim($request->search) . '%'))
            ->orderByDesc('sold_at')
            ->paginate($request->integer('per_page', 15));

        return SaleResource::collection($sales);
    }

    public function show(Sale $sale): SaleResource
    {
        return $this->present($sale);
    }

    /** POST /sales: full, partial, due (payments empty/omitted), or hold ("hold": true) */
    public function store(SaleRequest $request): JsonResponse
    {
        $sale = $this->service->create($request->user(), $request->validated());

        return $this->present($sale)->response()->setStatusCode(201);
    }

    /** PUT /sales/{id}: edit a held sale (re-syncs stock automatically) */
    public function update(SaleRequest $request, Sale $sale): SaleResource
    {
        return $this->present(
            $this->service->update($sale, $request->user(), $request->validated())
        );
    }

    /**
     * POST /sales/{id}/checkout:
     * - If sale is on HOLD: completes it (full, partial, or due if payments is empty).
     * - If sale is COMPLETED (unpaid/partial): records an additional payment (re-pay due).
     */
    public function checkout(Request $request, Sale $sale): SaleResource
    {
        $rules = $sale->status === 'completed'
            ? Rules::payments($request->user()->client_id, 'required')
            : Rules::payments($request->user()->client_id, 'sometimes');

        $data = $request->validate($rules);
        $payments = $data['payments'] ?? [];

        $updated = $sale->status === 'hold'
            ? $this->service->checkout($sale, $request->user(), $payments)
            : $this->service->addPayment($sale, $request->user(), $payments);

        return $this->present($updated);
    }

    /** POST /sales/{id}/void: void a completed sale and restore stock */
    public function void(Request $request, Sale $sale): SaleResource
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        return $this->present($this->service->void($sale, $request->user(), $data['reason']));
    }

    /** DELETE /sales/{id}: held sales only — restores reserved stock before deleting */
    public function destroy(Request $request, Sale $sale): JsonResponse
    {
        $this->service->deleteHold($sale, $request->user());

        return response()->json(['message' => 'Held sale deleted and stock returned successfully.']);
    }
}
