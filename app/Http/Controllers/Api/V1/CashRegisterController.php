<?php // app/Http/Controllers/Api/V1/CashRegisterController.php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\StockException;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\CashRegisterResource;
use App\Models\CashRegister;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CashRegisterController extends Controller
{
    public function index(Request $request)
    {
        return CashRegisterResource::collection(
            CashRegister::with('location')
                ->when($request->filled('location_id'), fn($q) => $q->where('location_id', $request->location_id))
                ->when($request->has('is_active'), fn($q) => $q->where('is_active', $request->boolean('is_active')))
                ->orderBy('code')->paginate($request->integer('per_page', 15))
        );
    }

    public function show(CashRegister $cashRegister): CashRegisterResource
    {
        return new CashRegisterResource($cashRegister->load('location'));
    }

    public function store(Request $request): JsonResponse
    {
        $r = CashRegister::create($this->validated($request) + ['client_id' => $request->user()->client_id]);

        return (new CashRegisterResource($r->load('location')))->response()->setStatusCode(201);
    }

    public function update(Request $request, CashRegister $cashRegister): CashRegisterResource
    {
        $cashRegister->update($this->validated($request, $cashRegister));

        return new CashRegisterResource($cashRegister->load('location'));
    }

    public function toggleStatus(CashRegister $cashRegister): CashRegisterResource
    {
        $cashRegister->update(['is_active' => ! $cashRegister->is_active]);

        return new CashRegisterResource($cashRegister->load('location'));
    }

    public function destroy(CashRegister $cashRegister): JsonResponse
    {
        if ($cashRegister->shifts()->exists()) {
            throw new StockException('This register has shifts. Deactivate it instead.');
        }

        $cashRegister->delete();

        return response()->json(['message' => 'Cash register deleted successfully.']);
    }

    private function validated(Request $request, ?CashRegister $register = null): array
    {
        $req = $register ? 'sometimes' : 'required';
        $cid = $request->user()->client_id;

        return $request->validate([
            'location_id' => [$req, Rule::exists('stock_locations', 'id')->where('client_id', $cid)],
            'code'        => [$req, 'string', 'max:30', Rule::unique('cash_registers', 'code')->where('client_id', $cid)->ignore($register?->id)],
            'name_en'     => [$req, 'string', 'max:255'],
            'name_kh'     => ['nullable', 'string', 'max:255'],
            'is_active'   => ['boolean'],
        ]);
    }
}
