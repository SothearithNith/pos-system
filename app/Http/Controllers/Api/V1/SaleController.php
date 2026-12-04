<?php // app/Http/Controllers/Api/V1/SaleController.php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\StockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SaleRequest;
use App\Http\Resources\Api\V1\SaleResource;
use App\Models\Sale;
use App\Services\SaleService;
use App\Support\Rules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
        $sales = Sale::query()
            ->with('customer')->withCount('items')
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
            ->when($request->filled('payment_status'), fn($q) => $q->where('payment_status', $request->payment_status))
            ->when($request->filled('customer_id'), fn($q) => $q->where('customer_id', $request->customer_id))
            ->when($request->filled('location_id'), fn($q) => $q->where('location_id', $request->location_id))
            ->when($request->filled('cash_shift_id'), fn($q) => $q->where('cash_shift_id', $request->cash_shift_id))
            ->when($request->filled('created_by'), fn($q) => $q->where('created_by', $request->created_by))
            ->when($request->filled('from'), fn($q) => $q->whereDate('sold_at', '>=', $request->from))
            ->when($request->filled('to'), fn($q) => $q->whereDate('sold_at', '<=', $request->to))
            ->when($request->filled('search'), fn($q) => $q->where('invoice_no', 'like', "%{$request->search}%"))
            ->orderByDesc('sold_at')
            ->paginate($request->integer('per_page', 15));

        return SaleResource::collection($sales);
    }

    public function show(Sale $sale): SaleResource
    {
        return $this->present($sale);
    }

    /** POST /sales: checkout, or park with "hold": true */
    public function store(SaleRequest $request): JsonResponse
    {
        $sale = $this->service->create($request->user(), $request->validated());

        return $this->present($sale)->response()->setStatusCode(201);
    }

    /** PUT /sales/{id}: edit a held sale (add/remove items, change customer, discount, note) */
    public function update(SaleRequest $request, Sale $sale): SaleResource
    {
        return $this->present(
            $this->service->update($sale, $request->user(), $request->validated())
        );
    }
    public function checkout(Request $request, Sale $sale): SaleResource
    {
        $data = $request->validate(Rules::payments($request->user()->client_id, 'required'));

        return $this->present($this->service->checkout($sale, $request->user(), $data['payments']));
    }

    public function void(Request $request, Sale $sale): SaleResource
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        return $this->present($this->service->void($sale, $request->user(), $data['reason']));
    }

    /** held sales only (completed ones are voided, never deleted) */
    public function destroy(Sale $sale): JsonResponse
    {
        if ($sale->status !== 'hold') {
            throw new StockException('Only held sales can be deleted. Void completed sales instead.');
        }

        $sale->delete();

        return response()->json(['message' => 'Held sale deleted successfully.']);
    }
}
