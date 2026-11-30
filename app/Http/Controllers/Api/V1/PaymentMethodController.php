<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PaymentMethodRequest;
use App\Http\Resources\Api\V1\PaymentMethodResource;
use App\Models\PaymentMethod;
use Illuminate\Http\Request;

class PaymentMethodController extends Controller
{
    public function index(Request $request)
    {
        $db = PaymentMethod::query()
            ->with('client')
            ->when($request->has('client_id'), function ($query) use ($request) {
                $query->where('client_id', $request->input('client_id'));
            })
            ->when($request->boolean('system_default'), function ($query) {
                $query->whereNull('client_id');
            })
            ->when($request->has('is_active'), function ($query) use ($request) {
                $query->where('is_active', $request->boolean('is_active'));
            })
            ->orderBy('id', 'desc')
            ->paginate($request->input('per_page', 10));

        return PaymentMethodResource::collection($db)
            ->additional([
                'message' => 'Payment Methods retrieved successfully.',
            ]);
    }

    public function store(PaymentMethodRequest $request)
    {
        $data = PaymentMethod::create($request->validated());

        $data->load('client');

        return (new PaymentMethodResource($data))
            ->additional([
                'message' => 'Payment Method created successfully.',
            ]);
    }

    public function show(PaymentMethod $payment_method)
    {
        $payment_method->load('client');

        return (new PaymentMethodResource($payment_method))
            ->additional([
                'message' => 'Payment Method retrieved successfully with ID ' . $payment_method->id . '.',
            ]);
    }

    public function update(PaymentMethodRequest $request, PaymentMethod $payment_method)
    {
        $payment_method->update($request->validated());

        $payment_method->load('client');

        return (new PaymentMethodResource($payment_method))
            ->additional([
                'message' => 'Payment Method updated successfully.',
            ]);
    }

    public function toggleStatus(PaymentMethod $payment_method)
    {
        $payment_method->update([
            'is_active' => !$payment_method->is_active,
        ]);

        return (new PaymentMethodResource($payment_method))
            ->additional([
                'message' => 'Payment Method status updated successfully.',
            ]);
    }

    public function destroy(PaymentMethod $payment_method)
    {
        $payment_method->delete();

        return response()->json([
            'message' => 'Payment Method deleted successfully.',
        ]);
    }
}
