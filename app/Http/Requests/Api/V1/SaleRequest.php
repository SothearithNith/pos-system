<?php

namespace App\Http\Requests\Api\V1;

use App\Support\Rules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $clientId = $this->user()->client_id;

        $rules = [
            'hold' => ['sometimes', 'boolean'],
            'pay_mode' => ['sometimes', Rule::in(['full', 'partial', 'due'])],
            'customer_id' => ['nullable', Rule::exists('customers', 'id')->where('client_id', $clientId)],
            'currency' => ['sometimes', 'string', 'size:3'],
            'exchange_rate' => ['sometimes', 'numeric', 'gt:0'],
            'coupon_code' => ['nullable', 'string', 'max:30'],
            'discount' => ['nullable', 'array'],
            'discount.type' => ['required_with:discount', Rule::in(['percent', 'fixed'])],
            'discount.value' => [
                'required_with:discount',
                'numeric',
                'gt:0',
                Rule::when($this->input('discount.type') === 'percent', ['max:100']),
            ],
            'note' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.variant_id' => ['required', 'uuid', Rules::variant($clientId), 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.discount_type' => ['nullable', 'required_with:items.*.discount_value', Rule::in(['percent', 'fixed'])],
            'items.*.discount_value' => ['nullable', 'numeric', 'min:0'],
        ];

        $skipPayments = $this->boolean('hold') || $this->input('pay_mode') === 'due';

        if (! $skipPayments && $this->filled('payments')) {
            $rules = [...$rules, ...Rules::payments($clientId, 'sometimes')];
        } else {
            $rules['payments'] = ['sometimes', 'nullable', 'array'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'hold.boolean' => 'The hold status must be true or false.',
            'customer_id.exists' => 'The selected customer is invalid.',
            'currency.string' => 'The currency must be a valid text.',
            'currency.size' => 'The currency must be exactly 3 characters.',
            'exchange_rate.numeric' => 'The exchange rate must be a number.',
            'exchange_rate.gt' => 'The exchange rate must be greater than 0.',
            'coupon_code.string' => 'The coupon code must be a valid text.',
            'coupon_code.max' => 'The coupon code may not exceed 30 characters.',
            'discount.array' => 'The discount must be a valid object.',
            'discount.type.required_with' => 'Please select a discount type.',
            'discount.type.in' => 'The discount type must be percent or fixed.',
            'discount.value.required_with' => 'Please enter a discount value.',
            'discount.value.numeric' => 'The discount value must be a number.',
            'discount.value.gt' => 'The discount value must be greater than 0.',
            'discount.value.max' => 'The percentage discount may not exceed 100%.',
            'note.string' => 'The note must be a valid text.',
            'items.required' => 'Please add at least one sale item.',
            'items.array' => 'The sale items must be an array.',
            'items.min' => 'Please add at least one sale item.',
            'items.*.variant_id.required' => 'Please select a product variant for each item.',
            'items.*.variant_id.uuid' => 'The selected product variant ID must be a valid UUID.',
            'items.*.variant_id.distinct' => 'Each product variant must be unique in the sale.',
            'items.*.quantity.required' => 'Please enter the quantity for each item.',
            'items.*.quantity.integer' => 'The quantity must be a whole number.',
            'items.*.quantity.min' => 'The quantity must be at least 1.',
            'items.*.discount_type.required_with' => 'Please select a discount type for the item.',
            'items.*.discount_type.in' => 'The item discount type must be percent or fixed.',
            'items.*.discount_value.numeric' => 'The item discount value must be a number.',
            'items.*.discount_value.min' => 'The item discount value must be at least 0.',
            'pay_mode.in' => 'The pay mode must be full, partial or due.',
        ];
    }
    protected function prepareForValidation(): void
    {
        $merge = [];

        // Same as web payload(): a discount only counts when value > 0
        if (is_array($discount = $this->input('discount'))) {
            $value = (float) ($discount['value'] ?? 0);
            $merge['discount'] = (! empty($discount['type']) && $value > 0)
                ? ['type' => $discount['type'], 'value' => $value]
                : null;
        }

        if (is_array($items = $this->input('items'))) {
            $merge['items'] = array_map(function ($i) {
                if (! is_array($i)) {
                    return $i;
                }
                $value = (float) ($i['discount_value'] ?? 0);
                $has = ! empty($i['discount_type']) && $value > 0;
                $i['discount_type'] = $has ? $i['discount_type'] : null;
                $i['discount_value'] = $has ? $value : null;

                return $i;
            }, $items);
        }

        if ($this->has('currency')) {
            $merge['currency'] = strtoupper((string) $this->input('currency'));
        }

        $this->merge($merge);
    }
}
