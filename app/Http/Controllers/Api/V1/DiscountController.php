<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\DiscountRequest;
use App\Http\Resources\Api\V1\DiscountResource;
use App\Models\Customer;
use App\Models\Discount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DiscountController extends Controller
{
    public function index(Request $request)
    {
        $discounts = Discount::query()
            ->with('group')
            ->when($request->filled('scope'), fn($q) => $q->where('scope', $request->scope))
            ->when($request->has('is_active'), fn($q) => $q->where('is_active', $request->boolean('is_active')))
            ->when($request->boolean('current'), fn($q) => $q->currentlyValid())
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->search;
                $q->where(fn($q) => $q->where('code', 'like', "%{$s}%")
                    ->orWhere('name_en', 'like', "%{$s}%")
                    ->orWhere('name_kh', 'like', "%{$s}%"));
            })
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return DiscountResource::collection($discounts);
    }

    public function show(Discount $discount): DiscountResource
    {
        return new DiscountResource($discount->load(['group', 'products', 'categories']));
    }
    public function showByCode(string $code): DiscountResource
    {
        $discount = Discount::where('code', $code)
            ->with(['group', 'products', 'categories'])
            ->firstOrFail();

        return new DiscountResource($discount);
    }

    public function store(DiscountRequest $request): JsonResponse
    {
        $discount = DB::transaction(function () use ($request) {
            $data = $request->validated();

            $discount = Discount::create([
                ...collect($data)->except(['product_ids', 'category_ids'])->all(),
                'created_by' => $request->user()->id,
            ]);

            $this->syncTargets($discount, $data);

            return $discount;
        });

        return (new DiscountResource($discount->load(['group', 'products', 'categories'])))
            ->response()
            ->setStatusCode(201);
    }

    public function update(DiscountRequest $request, Discount $discount): DiscountResource
    {
        DB::transaction(function () use ($request, $discount) {
            $data = $request->validated();

            $discount->update(collect($data)->except(['product_ids', 'category_ids'])->all());
            $this->syncTargets($discount, $data);
        });

        return new DiscountResource($discount->load(['group', 'products', 'categories']));
    }

    public function destroy(Discount $discount): JsonResponse
    {
        $discount->delete(); // pivots cascade

        return response()->json(['message' => 'Discount deleted successfully.']);
    }

    /**
     * POS: check a coupon before applying it.
     * POST /discounts/validate { code, order_amount, customer_id? }
     */
    public function validateCoupon(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string'],
            'order_amount' => ['required', 'numeric', 'min:0'],
            'customer_id' => ['nullable', 'integer'],
        ]);

        $discount = Discount::currentlyValid()->where('code', $data['code'])->first();

        if (! $discount) {
            return response()->json(['message' => 'Coupon is invalid or expired.'], 422);
        }

        if ((float) $data['order_amount'] < (float) $discount->min_order_amount) {
            return response()->json([
                'message' => "Minimum order amount is {$discount->min_order_amount}.",
            ], 422);
        }

        if ($discount->customer_group_id) {
            $customer = isset($data['customer_id']) ? Customer::find($data['customer_id']) : null;

            if (! $customer || $customer->customer_group_id !== $discount->customer_group_id) {
                return response()->json(['message' => 'This coupon is not available for this customer.'], 422);
            }
        }

        return response()->json([
            'data' => [
                'discount'        => new DiscountResource($discount->load(['products', 'categories'])),
                'discount_amount' => $discount->calculate((float) $data['order_amount']),
            ],
        ]);
    }

    private function syncTargets(Discount $discount, array $data): void
    {
        if (array_key_exists('product_ids', $data)) {
            $discount->products()->sync($data['product_ids'] ?? []);
        }

        if (array_key_exists('category_ids', $data)) {
            $discount->categories()->sync($data['category_ids'] ?? []);
        }

        // switching scope away from product/category clears the old targets
        if ($discount->scope === 'order') {
            $discount->products()->detach();
            $discount->categories()->detach();
        }
    }
}
