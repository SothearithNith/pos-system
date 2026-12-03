<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\StockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PurchaseRequest;
use App\Http\Resources\Api\V1\PurchaseResource;
use App\Models\Purchase;
use App\Services\CodeGenerator;
use App\Services\PurchaseService;
use App\Support\Rules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    private const WITH = ['supplier', 'location', 'items.variant', 'payments.paymentMethod'];

    public function __construct(private PurchaseService $service) {}

    public function index(Request $request)
    {
        $purchases = Purchase::query()
            ->with(['supplier', 'location'])->withCount('items')
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
            ->when($request->filled('payment_status'), fn($q) => $q->where('payment_status', $request->payment_status))
            ->when($request->filled('supplier_id'), fn($q) => $q->where('supplier_id', $request->supplier_id))
            ->when($request->filled('location_id'), fn($q) => $q->where('location_id', $request->location_id))
            ->when($request->filled('from'), fn($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn($q) => $q->whereDate('created_at', '<=', $request->to))
            ->when($request->filled('search'), fn($q) => $q->where(fn($q) => $q
                ->where('purchase_no', 'like', "%{$request->search}%")
                ->orWhere('supplier_invoice_no', 'like', "%{$request->search}%")))
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return PurchaseResource::collection($purchases);
    }

    public function show(Purchase $purchase): PurchaseResource
    {
        return $this->present($purchase);
    }

    public function store(PurchaseRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $purchase = DB::transaction(function () use ($data, $user) {
            $rate = (float) ($data['exchange_rate'] ?? 1);

            [$lines, $totals] = $this->service->calculate(
                $data['items'],
                (float) ($data['discount_amount'] ?? 0),
                (float) ($data['tax_amount'] ?? 0),
                $rate,
            );

            $p = Purchase::create([
                'client_id' => $user->client_id,
                'location_id' => $data['location_id'],
                'supplier_id' => $data['supplier_id'],
                'purchase_no' => CodeGenerator::generate($user->client_id, 'purchase', 'PO'),
                'supplier_invoice_no' => $data['supplier_invoice_no'] ?? null,
                'currency' => $data['currency'] ?? 'USD',
                'exchange_rate' => $rate,
                ...$totals,
                'status' => 'draft',
                'note' => $data['note'] ?? null,
                'created_by' => $user->id,
            ]);

            $p->items()->createMany($lines);

            return $p;
        });

        return (new PurchaseResource($purchase->load(self::WITH)))->response()->setStatusCode(201);
    }

    /** draft only */
    public function update(PurchaseRequest $request, Purchase $purchase): PurchaseResource
    {
        if ($purchase->status !== 'draft') {
            throw new StockException('Only draft purchases can be edited.');
        }

        $data = $request->validated();

        DB::transaction(function () use ($data, $purchase) {
            $rate  = (float) ($data['exchange_rate'] ?? $purchase->exchange_rate);
            $items = $data['items'] ?? $purchase->items->map(fn($i) => [
                'variant_id' => $i->variant_id,
                'quantity' => $i->quantity,
                'unit_cost' => $i->unit_cost,
                'discount_amount' => $i->discount_amount,
            ])->all();

            [$lines, $totals] = $this->service->calculate(
                $items,
                (float) ($data['discount_amount'] ?? $purchase->discount_amount),
                (float) ($data['tax_amount'] ?? $purchase->tax_amount),
                $rate,
            );

            $purchase->update([
                ...collect($data)->only(['supplier_id', 'location_id', 'supplier_invoice_no', 'currency', 'note'])->all(),
                'exchange_rate' => $rate,
                ...$totals,
            ]);

            if (isset($data['items'])) {
                $purchase->items()->delete();
                $purchase->items()->createMany($lines);
            }
        });

        return new PurchaseResource($purchase->fresh()->load(self::WITH));
    }

    public function destroy(Purchase $purchase): JsonResponse
    {
        if (! in_array($purchase->status, ['draft', 'cancelled'])) {
            throw new StockException('Only draft or cancelled purchases can be deleted.');
        }

        $purchase->delete(); // items + payments cascade

        return response()->json(['message' => 'Purchase deleted successfully.']);
    }

    public function order(Purchase $purchase): PurchaseResource
    {
        return $this->present($this->service->order($purchase));
    }

    /** body optional: { "items": [ { "item_id": 1, "quantity": 20 } ] } */
    public function receive(Request $request, Purchase $purchase): PurchaseResource
    {
        $data = $request->validate([
            'items'            => ['sometimes', 'array', 'min:1'],
            'items.*.item_id'  => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        return $this->present($this->service->receive($purchase, $data['items'] ?? null, $request->user()->id));
    }

    public function pay(Request $request, Purchase $purchase): PurchaseResource
    {
        $data = $request->validate([
            'payment_method_id' => ['required', Rules::paymentMethod($request->user()->client_id)],
            'amount'            => ['required', 'numeric', 'gt:0'],
            'currency'          => ['nullable', 'string', 'size:3'],
            'exchange_rate'     => ['nullable', 'numeric', 'gt:0'],
            'reference_no'      => ['nullable', 'string', 'max:255'],
            'paid_at'           => ['nullable', 'date'],
        ]);

        $p = $this->service->pay($purchase, $data, $request->user()->id);

        return new PurchaseResource($p->load(self::WITH));
    }

    public function cancel(Purchase $purchase): PurchaseResource
    {
        return new PurchaseResource($this->service->cancel($purchase)->load(self::WITH));
    }
    private function present(Purchase $purchase): PurchaseResource
    {
        $purchase->load(self::WITH)->setRelation('movements', $purchase->stockMovements());

        return new PurchaseResource($purchase);
    }
}
