<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\StockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StockTransferRequest;
use App\Http\Resources\Api\V1\StockTransferResource;
use App\Models\StockTransfer;
use App\Services\CodeGenerator;
use App\Services\StockService;
use App\Services\StockTransferTelegramMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockTransferController extends Controller
{
    public function __construct(private StockService $stock) {}

    public function index(Request $request)
    {
        $transfers = StockTransfer::query()
            ->with(['fromLocation', 'toLocation'])
            ->withCount('items')
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
            ->when($request->filled('from_location_id'), fn($q) => $q->where('from_location_id', $request->from_location_id))
            ->when($request->filled('to_location_id'), fn($q) => $q->where('to_location_id', $request->to_location_id))
            ->when($request->filled('search'), fn($q) => $q->where('transfer_no', 'like', "%{$request->search}%"))
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return StockTransferResource::collection($transfers);
    }

    public function show(StockTransfer $stockTransfer): StockTransferResource
    {
        return new StockTransferResource($stockTransfer->load(['fromLocation', 'toLocation', 'items.variant']));
    }

    public function store(StockTransferRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $transfer = DB::transaction(function () use ($data, $user) {
            $transfer = StockTransfer::create([
                'client_id' => $user->client_id,
                'transfer_no' => CodeGenerator::generate($user->client_id, 'stock_transfer', 'TRF'),
                'from_location_id' => $data['from_location_id'],
                'to_location_id' => $data['to_location_id'],
                'status' => 'pending',
                'note' => $data['note'] ?? null,
                'created_by' => $user->id,
            ]);

            $transfer->items()->createMany($data['items']);

            return $transfer;
        });

        StockTransferTelegramMessage::send($transfer,  'created');
        return (new StockTransferResource($transfer->load(['fromLocation', 'toLocation', 'items.variant'])))
            ->response()->setStatusCode(201);
    }

    public function update(StockTransferRequest $request, StockTransfer $stockTransfer): StockTransferResource
    {
        $this->ensurePending($stockTransfer);

        $data = $request->validated();
        $from = $data['from_location_id'] ?? $stockTransfer->from_location_id;
        $to   = $data['to_location_id'] ?? $stockTransfer->to_location_id;
        if ($from === $to) {
            throw new StockException('Source and destination must be different locations.');
        }

        DB::transaction(function () use ($data, $stockTransfer) {
            $stockTransfer->update(collect($data)->only(['from_location_id', 'to_location_id', 'note'])->all());

            if (isset($data['items'])) {
                $stockTransfer->items()->delete();
                $stockTransfer->items()->createMany($data['items']);
            }
        });
        StockTransferTelegramMessage::send($stockTransfer,  'updated');
        return new StockTransferResource($stockTransfer->load(['fromLocation', 'toLocation', 'items.variant']));
    }

    public function destroy(StockTransfer $stockTransfer): JsonResponse
    {
        if (! in_array($stockTransfer->status, ['pending', 'cancelled'])) {
            throw new StockException('Only pending or cancelled transfers can be deleted.');
        }

        $stockTransfer->delete();
        StockTransferTelegramMessage::send($stockTransfer,  'deleted');
        return response()->json(['message' => 'Stock transfer deleted successfully.']);
    }

    /** pending -> in_transit: stock leaves the source location */
    public function ship(Request $request, StockTransfer $stockTransfer): StockTransferResource
    {
        $t = $this->stock->shipTransfer($stockTransfer, $request->user()->id);
        StockTransferTelegramMessage::send($t,  'shipped');
        return new StockTransferResource($t->load(['fromLocation', 'toLocation', 'items.variant']));
    }

    /** in_transit -> received: stock arrives at the destination */
    public function receive(Request $request, StockTransfer $stockTransfer): StockTransferResource
    {
        $t = $this->stock->receiveTransfer($stockTransfer, $request->user()->id);

        StockTransferTelegramMessage::send($t,  'received');
        return new StockTransferResource($t->load(['fromLocation', 'toLocation', 'items.variant']));
    }

    public function cancel(Request $request, StockTransfer $stockTransfer): StockTransferResource
    {
        $t = $this->stock->cancelTransfer($stockTransfer, $request->user()->id);
        StockTransferTelegramMessage::send($t,  'cancelled');
        return new StockTransferResource($t->load(['fromLocation', 'toLocation', 'items.variant']));
    }

    private function ensurePending(StockTransfer $transfer): void
    {
        if ($transfer->status !== 'pending') {
            throw new StockException('Only pending transfers can be changed.');
        }
    }
}
