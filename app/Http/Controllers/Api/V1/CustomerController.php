<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CustomerRequest;
use App\Http\Resources\Api\V1\CustomerResource;
use App\Models\Customer;
use App\Models\CustomerGroup;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    /** GET /customers */
    public function index(Request $request)
    {
        $sort = in_array($request->sort, ['name_en', 'code', 'total_spent', 'total_orders', 'last_purchase_at', 'created_at'])
            ? $request->sort
            : 'created_at';
        $dir = $request->input('direction') === 'asc' ? 'asc' : 'desc';

        $customers = Customer::query()
            ->with('group')
            ->when($request->filled('customer_group_id'), fn($q) => $q->where('customer_group_id', $request->customer_group_id))
            ->when($request->has('is_active'), fn($q) => $q->where('is_active', $request->boolean('is_active')))
            ->when($request->has('is_default'), fn($q) => $q->where('is_default', $request->boolean('is_default')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->search;
                $q->where(fn($q) => $q->where('name_en', 'ilike', "%{$s}%")
                    ->orWhere('name_kh', 'ilike', "%{$s}%")
                    ->orWhere('phone', 'ilike', "%{$s}%")
                    ->orWhere('code', 'ilike', "%{$s}%")
                    ->orWhere('email', 'ilike', "%{$s}%"));
            })
            ->orderByDesc('is_default')
            ->orderBy($sort, $dir)
            ->paginate($request->integer('per_page', 15));

        return CustomerResource::collection($customers);
    }

    /** GET /customers/lookup?q=0123 : POS quick search, max 10 results */
    public function lookup(Request $request)
    {
        $request->validate(['q' => ['required', 'string', 'min:2']]);

        $s = $request->q;

        $customers = Customer::query()
            ->with('group')
            ->where('is_active', true)
            ->where(fn($q) => $q->where('phone', 'ilike', "{$s}%")
                ->orWhere('code', 'ilike', "{$s}%")
                ->orWhere('name_en', 'ilike', "%{$s}%")
                ->orWhere('name_kh', 'ilike', "%{$s}%"))
            ->orderByDesc('is_default')
            ->limit(10)
            ->get();

        return CustomerResource::collection($customers);
    }

    /** GET /customers/{customer} */
    public function show(Customer $customer): CustomerResource
    {
        return new CustomerResource($customer->load('group'));
    }

    /** POST /customers */
    public function store(CustomerRequest $request): JsonResponse
    {
        $data = $request->validated();

        if (empty($data['customer_group_id'])) {
            $data['customer_group_id'] = CustomerGroup::where('is_default', true)->value('id');
        }

        if (! empty($data['is_default'])) {
            $data['is_active'] = true;
        }

        $customer = DB::transaction(function () use ($data) {
            if (! empty($data['is_default'])) {
                Customer::where('is_default', true)->update(['is_default' => false]);
            }

            return Customer::create($data);
        });

        return (new CustomerResource($customer->load('group')))
            ->response()
            ->setStatusCode(201);
    }

    /** PUT/PATCH /customers/{customer} */
    public function update(CustomerRequest $request, Customer $customer): CustomerResource|JsonResponse
    {
        $data = $request->validated();

        $willBeDefault = array_key_exists('is_default', $data)
            ? (bool) $data['is_default']
            : (bool) $customer->is_default;

        if ($willBeDefault && array_key_exists('is_active', $data) && ! $data['is_active']) {
            return response()->json([
                'message' => 'Cannot deactivate the default customer. Set another customer as default first.',
            ], 422);
        }

        if ($willBeDefault) {
            $data['is_active'] = true;
        }

        DB::transaction(function () use ($customer, $data) {
            if (! empty($data['is_default'])) {
                Customer::where('id', '!=', $customer->id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            $customer->update($data);
        });

        return new CustomerResource($customer->fresh()->load('group'));
    }

    /** DELETE /customers/{customer} */
    public function destroy(Customer $customer): JsonResponse
    {
        if ($customer->is_default) {
            return response()->json([
                'message' => 'Cannot delete the default customer. Set another customer as default first.',
            ], 422);
        }

        try {
            $customer->delete();
        } catch (QueryException) {
            return response()->json([
                'message' => 'This customer has sales history. Deactivate the customer instead.',
            ], 422);
        }

        return response()->json(['message' => 'Customer deleted successfully.']);
    }
}
