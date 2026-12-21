<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SaleRequest;
use App\Http\Resources\Api\V1\SaleResource;
use App\Models\Customer;
use App\Models\Sale;
use App\Services\SaleService;
use App\Support\Rules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SaleController extends Controller
{
    private const WITH = ['customer', 'items', 'payments.paymentMethod'];

    public function __construct(private SaleService $service) {}

    private function present(Sale $sale): SaleResource
    {
        $sale->load(self::WITH)->setRelation('movements', $sale->stockMovements());

        return new SaleResource($sale);
    }

    /** GET /sales: same filters + stats as the web Sales page */
    public function index(Request $request)
    {
        $like = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $term = '%' . trim((string) $request->search) . '%';

        $base = Sale::query()
            ->when($request->filled('payment_status'), fn($q) => $q->where('payment_status', $request->payment_status))
            ->when($request->filled('customer_id'), fn($q) => $q->where('customer_id', $request->customer_id))
            ->when($request->filled('location_id'), fn($q) => $q->where('location_id', $request->location_id))
            ->when($request->filled('cash_shift_id'), fn($q) => $q->where('cash_shift_id', $request->cash_shift_id))
            ->when($request->filled('created_by'), fn($q) => $q->where('created_by', $request->created_by))
            ->when($request->filled('from'), fn($q) => $q->whereDate('sold_at', '>=', $request->from))
            ->when($request->filled('to'), fn($q) => $q->whereDate('sold_at', '<=', $request->to))
            ->when($request->filled('search'), fn($q) => $q->where(fn($w) => $w
                ->where('invoice_no', $like, $term)
                ->orWhereIn('customer_id', Customer::query()
                    ->where(fn($c) => $c->where('name_en', $like, $term)->orWhere('phone', $like, $term))
                    ->select('id'))));

        $completed = (clone $base)->where('status', 'completed');

        $stats = [
            'total' => (clone $base)->count(),
            'completed' => (clone $completed)->count(),
            'hold' => (clone $base)->where('status', 'hold')->count(),
            'void' => (clone $base)->where('status', 'void')->count(),
            'revenue' => (float) (clone $completed)->sum('total_base'),
            'due_count' => (clone $completed)->whereIn('payment_status', ['unpaid', 'partial'])->count(),
            'due_total' => (float) (clone $completed)
                ->whereIn('payment_status', ['unpaid', 'partial'])
                ->selectRaw('COALESCE(SUM(GREATEST(total - paid_amount, 0)), 0) as due')
                ->value('due'),
        ];

        $sales = $base
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
            ->with('customer')
            ->withCount('items')
            ->orderByDesc('sold_at')
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 15));

        return SaleResource::collection($sales)->additional(['stats' => $stats]);
    }

    public function show(Sale $sale): SaleResource
    {
        return $this->present($sale);
    }

    /** POST /sales/quote: totals for the POS screen, nothing is saved */
    public function quote(SaleRequest $request): JsonResponse
    {
        return response()->json([
            'data' => $this->service->quote($request->user(), $request->validated()),
        ]);
    }

    /**
     * POST /sales
     * hold=true            => held sale (stock reserved)
     * pay_mode=full|partial => needs payments (unless total is 0)
     * pay_mode=due          => completed, unpaid
     */
    public function store(SaleRequest $request): JsonResponse
    {
        $sale = $this->service->create($request->user(), $request->validated());

        return $this->present($sale)->response()->setStatusCode(201);
    }

    /**
     * PUT /sales/{id}/update: edit a held sale.
     * hold=true (default) => stays on hold
     * hold=false          => edit + complete in ONE transaction (like the web "Complete" button)
     */
    public function update(SaleRequest $request, Sale $sale): SaleResource
    {
        $data = $request->validated();
        $hold = (bool) ($data['hold'] ?? true);
        $user = $request->user();

        $result = DB::transaction(function () use ($sale, $user, $data, $hold) {
            $updated = $this->service->update($sale, $user, $data);

            return $hold
                ? $updated
                : $this->service->checkout($updated, $user, $data['payments'] ?? [], $data['pay_mode'] ?? 'full');
        });

        return $this->present($result);
    }

    /**
     * POST /sales/{id}/checkout
     * - HOLD      => complete it (pay_mode full|partial needs payments, due needs none)
     * - COMPLETED => add a payment to a Due/Partial sale (payments required)
     */
    public function checkout(Request $request, Sale $sale): SaleResource
    {
        $request->validate(['pay_mode' => ['sometimes', Rule::in(['full', 'partial', 'due'])]]);

        $mode = $request->input('pay_mode', 'full');
        $needsPayments = $sale->status === 'completed'
            || ($mode !== 'due' && (float) $sale->total > 0);

        $data = $request->validate(
            Rules::payments($request->user()->client_id, $needsPayments ? 'required' : 'sometimes')
        );
        $payments = $data['payments'] ?? [];

        $updated = $sale->status === 'hold'
            ? $this->service->checkout($sale, $request->user(), $payments, $mode)
            : $this->service->addPayment($sale, $request->user(), $payments);

        return $this->present($updated);
    }

    /** POST /sales/{id}/void */
    public function void(Request $request, Sale $sale): SaleResource
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        return $this->present($this->service->void($sale, $request->user(), $data['reason']));
    }

    /** DELETE /sales/{id}: held only, stock returned */
    public function destroy(Request $request, Sale $sale): JsonResponse
    {
        $this->service->deleteHold($sale, $request->user());

        return response()->json(['message' => 'Held sale deleted and stock returned successfully.']);
    }
}
