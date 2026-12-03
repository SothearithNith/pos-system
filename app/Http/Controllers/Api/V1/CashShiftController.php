<?php // app/Http/Controllers/Api/V1/CashShiftController.php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\CashShiftResource;
use App\Models\CashShift;
use App\Services\ShiftService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CashShiftController extends Controller
{
    public function __construct(private ShiftService $service) {}

    public function index(Request $request)
    {
        return CashShiftResource::collection(
            CashShift::with('register')
                ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
                ->when($request->filled('cash_register_id'), fn($q) => $q->where('cash_register_id', $request->cash_register_id))
                ->when($request->filled('cashier_id'), fn($q) => $q->where('cashier_id', $request->cashier_id))
                ->when($request->filled('from'), fn($q) => $q->whereDate('opened_at', '>=', $request->from))
                ->when($request->filled('to'), fn($q) => $q->whereDate('opened_at', '<=', $request->to))
                ->latest('opened_at')->paginate($request->integer('per_page', 15))
        );
    }

    /** GET /shifts/current: my open shift (404 if none) */
    public function current(Request $request): CashShiftResource
    {
        $shift = CashShift::with('register')
            ->where('cashier_id', $request->user()->id)->where('status', 'open')->firstOrFail();

        return (new CashShiftResource($shift))->additional(['summary' => $this->service->summary($shift)]);
    }

    public function show(CashShift $cashShift): CashShiftResource
    {
        return (new CashShiftResource($cashShift->load('register')))
            ->additional(['summary' => $this->service->summary($cashShift)]);
    }

    public function open(Request $request): JsonResponse
    {
        $data = $request->validate([
            'cash_register_id' => ['required', Rule::exists('cash_registers', 'id')->where('client_id', $request->user()->client_id)],
            'opening_cash'     => ['required', 'numeric', 'min:0'],
            'note'             => ['nullable', 'string'],
        ]);

        $shift = $this->service->open($request->user(), $data['cash_register_id'], (float) $data['opening_cash'], $data['note'] ?? null);

        return (new CashShiftResource($shift->load('register')))->response()->setStatusCode(201);
    }

    public function close(Request $request, CashShift $cashShift): CashShiftResource
    {
        $data = $request->validate([
            'closing_cash' => ['required', 'numeric', 'min:0'],
            'note'         => ['nullable', 'string'],
        ]);

        $shift = $this->service->close($cashShift, (float) $data['closing_cash'], $data['note'] ?? null);

        return (new CashShiftResource($shift->load('register')))
            ->additional(['summary' => $this->service->summary($shift)]);
    }
}
