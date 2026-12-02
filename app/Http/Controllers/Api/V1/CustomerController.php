<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CustomerRequest;
use App\Http\Resources\Api\V1\CustomerResource;
use App\Models\Customer;
use App\Models\CustomerGroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->search;
                $q->where(fn($q) => $q->where('name_en', 'like', "%{$s}%")
                    ->orWhere('name_kh', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%")
                    ->orWhere('code', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%"));
            })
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
            ->where(fn($q) => $q->where('phone', 'like', "{$s}%")
                ->orWhere('code', 'like', "{$s}%")
                ->orWhere('name_en', 'like', "%{$s}%")
                ->orWhere('name_kh', 'like', "%{$s}%"))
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

        // fall back to the default group when none is given
        if (empty($data['customer_group_id'])) {
            $data['customer_group_id'] = CustomerGroup::where('is_default', true)->value('id');
        }

        // code is generated in the Customer model (creating event)
        $customer = Customer::create($data);

        return (new CustomerResource($customer->load('group')))
            ->response()
            ->setStatusCode(201);
    }

    /** PUT/PATCH /customers/{customer} */
    public function update(CustomerRequest $request, Customer $customer): CustomerResource
    {
        $customer->update($request->validated());

        return new CustomerResource($customer->load('group'));
    }

    /** DELETE /customers/{customer} */
    public function destroy(Customer $customer): JsonResponse
    {
        $customer->delete();

        return response()->json(['message' => 'Customer deleted successfully.']);
    }
}
