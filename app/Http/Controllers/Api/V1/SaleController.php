<?php // app/Http/Controllers/Api/V1/SaleController.php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\StockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SaleRequest;
use App\Http\Resources\Api\V1\SaleResource;
use App\Models\Customer;
use App\Models\Sale;
use App\Services\LowStockTelegramMessage;
use App\Services\SaleService;
use App\Services\SaleTelegramMessage;
use App\Support\Money;
use App\Support\PaymentRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SaleController extends Controller
{
    private const WITH = ['customer', 'items', 'payments.paymentMethod'];

    public function __construct(private SaleService $service) {}

    private function present(Sale $sale): SaleResource
    {
        $sale->load(self::WITH)->setRelation('movements', $sale->stockMovements());

        // a due balance is collected at today's rate, like the web
        return (new SaleResource($sale))->additional(['exchange_rate_today' => Money::usdToKhr($sale->client_id)]);
    }

    /** Business errors (stock, shift, change mismatch) come back as 422 */
    private function guarded(callable $work): mixed
    {
        try {
            return $work();
        } catch (StockException $e) {
            throw ValidationException::withMessages(['sale' => $e->getMessage()]);
        }
    }

    private function sendSaleNotifications(Sale $sale): void
    {
        if ($sale->status !== 'completed') {
            return;
        }

        SaleTelegramMessage::send($sale, 'sale');
        LowStockTelegramMessage::send($sale);
    }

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
        $owing = (clone $completed)->whereIn('payment_status', ['unpaid', 'partial']);

        $today = $request->user()->client_id ? Money::usdToKhr($request->user()->client_id) : 0;
        $rate = 'CASE WHEN exchange_rate > 1 THEN exchange_rate ELSE ? END';
        $due = "GREATEST(total - paid_amount, 0) / CASE WHEN currency = 'KHR' THEN NULLIF(exchange_rate, 0) ELSE 1 END";
        $sum = fn($query, string $sql, array $bind = []) => (float) (clone $query)
            ->selectRaw("COALESCE(SUM($sql), 0) as s", $bind)->value('s');

        $stats = [
            'total' => (clone $base)->count(),
            'completed' => (clone $completed)->count(),
            'hold' => (clone $base)->where('status', 'hold')->count(),
            'void' => (clone $base)->where('status', 'void')->count(),
            'revenue' => (float) (clone $completed)->sum('total_base'),
            'revenue_khr' => $sum($completed, "total_base * $rate", [$today]),
            'due_count' => (clone $owing)->count(),
            'due_total' => $sum($owing, $due),
            'due_khr' => $sum($owing, "($due) * $rate", [$today]),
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

    /** Totals in both currencies; with payments[] it also previews the change */
    public function quote(SaleRequest $request): JsonResponse
    {
        $data = $request->validated();
        $quote = $this->guarded(fn() => $this->service->quote($request->user(), $data));
        $rate = Money::usdToKhr($request->user()->client_id);
        $total = (float) $quote['total'];

        return response()->json(['data' => [
            ...$quote,
            'exchange_rate' => $rate,
            'total_khr' => $rate > 0 ? ceil(round($total * $rate, 2) / 100) * 100 : null,
            'tender' => PaymentRules::tender($total, $data['payments'] ?? [], $rate),
        ]]);
    }

    public function store(SaleRequest $request): JsonResponse
    {
        $sale = $this->guarded(fn() => $this->service->create($request->user(), $request->validated()));
        $this->sendSaleNotifications($sale);

        return $this->present($sale)->response()->setStatusCode(201);
    }

    public function update(SaleRequest $request, Sale $sale): SaleResource
    {
        $data = $request->validated();
        $hold = (bool) ($data['hold'] ?? true);
        $user = $request->user();

        $result = $this->guarded(fn() => DB::transaction(function () use ($sale, $user, $data, $hold) {
            $updated = $this->service->update($sale, $user, $data);

            return $hold
                ? $updated
                : $this->service->checkout($updated, $user, $data['payments'] ?? [], $data['pay_mode'] ?? 'full');
        }));

        $this->sendSaleNotifications($result);

        return $this->present($result);
    }

    public function checkout(Request $request, Sale $sale): SaleResource
    {
        $request->validate(['pay_mode' => ['sometimes', Rule::in(['full', 'partial', 'due'])]]);

        $wasHold = $sale->status === 'hold';
        $mode = $request->input('pay_mode', 'full');
        $needsPayments = $sale->status === 'completed' || ($mode !== 'due' && (float) $sale->total > 0);
        $clientId = $request->user()->client_id;

        $data = $request->validate(PaymentRules::rules($clientId, $needsPayments ? 'required' : 'sometimes'));
        $payments = $data['payments'] ?? [];
        PaymentRules::check($payments, $clientId);

        $before = $sale->payments()->get()->modelKeys();

        $updated = $this->guarded(fn() => $wasHold
            ? $this->service->checkout($sale, $request->user(), $payments, $mode)
            : $this->service->addPayment($sale, $request->user(), $payments));

        $new = array_values(array_diff($updated->payments()->get()->modelKeys(), $before));

        SaleTelegramMessage::send($updated, $wasHold ? 'sale' : 'payment', $new);

        if ($wasHold && $updated->status === 'completed') {
            LowStockTelegramMessage::send($updated);
        }

        return $this->present($updated);
    }

    /** POST /sales/{id}/void */
    public function void(Request $request, Sale $sale): SaleResource
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $voided = $this->guarded(fn() => $this->service->void($sale, $request->user(), $data['reason']));

        SaleTelegramMessage::send($voided, 'sale_void');

        return $this->present($voided);
    }

    /** DELETE /sales/{id}: held only, stock returned */
    public function destroy(Request $request, Sale $sale): JsonResponse
    {
        $this->guarded(fn() => $this->service->deleteHold($sale, $request->user()));

        return response()->json(['message' => 'Held sale deleted and stock returned successfully.']);
    }
}
