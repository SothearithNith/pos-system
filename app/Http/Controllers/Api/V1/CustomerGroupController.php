<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CustomerGroupRequest;
use App\Http\Resources\Api\V1\CustomerGroupResource;
use App\Models\CustomerGroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerGroupController extends Controller
{
    public function index(Request $request)
    {
        $groups = CustomerGroup::query()
            ->withCount('customers')
            ->when($request->has('is_active'), fn($q) => $q->where('is_active', $request->boolean('is_active')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->search;
                $q->where(fn($q) => $q->where('name_en', 'like', "%{$s}%")
                    ->orWhere('name_kh', 'like', "%{$s}%"));
            })
            ->orderBy('min_total_spent')
            ->paginate($request->integer('per_page', 15));

        return CustomerGroupResource::collection($groups);
    }

    public function show(CustomerGroup $customerGroup): CustomerGroupResource
    {
        return new CustomerGroupResource($customerGroup->loadCount('customers'));
    }

    public function store(CustomerGroupRequest $request): JsonResponse
    {
        $group = DB::transaction(function () use ($request) {
            $data = $request->validated();

            if (! empty($data['is_default'])) {
                CustomerGroup::where('is_default', true)->update(['is_default' => false]);
            }

            return CustomerGroup::create($data);
        });

        return (new CustomerGroupResource($group))->response()->setStatusCode(201);
    }

    public function update(CustomerGroupRequest $request, CustomerGroup $customerGroup): CustomerGroupResource
    {
        DB::transaction(function () use ($request, $customerGroup) {
            $data = $request->validated();

            if (isset($data['is_default']) && $data['is_default']) {
                CustomerGroup::where('client_id', $customerGroup->client_id)
                    ->where('is_default', true)
                    ->whereKeyNot($customerGroup->id)
                    ->update(['is_default' => false]);
            }

            $customerGroup->update($data);
        });

        return new CustomerGroupResource(
            $customerGroup->refresh()->loadCount('customers')
        );
    }

    public function destroy(CustomerGroup $customerGroup): JsonResponse
    {
        if ($customerGroup->is_default) {
            return response()->json(['message' => 'The default group cannot be deleted.'], 422);
        }

        // customers.customer_group_id is nullOnDelete, so members just lose their group
        $customerGroup->delete();

        return response()->json(['message' => 'Customer group deleted successfully.']);
    }
    public function toggleStatus(CustomerGroup $customerGroup): CustomerGroupResource
    {
        $customerGroup->update([
            'is_active' => ! $customerGroup->is_active,
        ]);

        return (new CustomerGroupResource($customerGroup))->additional([
            'message' => $customerGroup->is_active
                ? 'Customer group activated successfully.'
                : 'Customer group deactivated successfully.',
        ]);
    }
}
