<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DiscountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $req      = $this->isMethod('POST') ? 'required' : 'sometimes';
        $clientId = $this->user()->client_id;
        $ignoreId = $this->route('discount')?->id;
        $scope    = $this->input('scope', $this->route('discount')?->scope ?? 'order');

        return [
            'code' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('discounts', 'code')
                    ->where('client_id', $clientId)
                    ->ignore($ignoreId),
            ],

            'name_en' => [$req, 'string', 'max:255'],
            'name_kh' => ['nullable', 'string', 'max:255'],

            'type' => [$req, Rule::in(['percent', 'fixed'])],

            'value' => [
                $req,
                'numeric',
                'gt:0',
                Rule::when($this->input('type') === 'percent', ['max:100']),
            ],

            'scope' => ['sometimes', Rule::in(['order', 'product', 'category'])],

            'customer_group_id' => [
                'nullable',
                Rule::exists('customer_groups', 'id')->where('client_id', $clientId),
            ],

            'min_order_amount' => ['nullable', 'numeric', 'min:0'],
            'max_discount_amount' => ['nullable', 'numeric', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],

            'product_ids' => [
                Rule::requiredIf($scope === 'product' && $this->isMethod('POST')),
                'array',
            ],
            'product_ids.*' => ['uuid', 'exists:products,id'],

            'category_ids' => [
                Rule::requiredIf($scope === 'category' && $this->isMethod('POST')),
                'array',
            ],
            'category_ids.*' => ['integer', 'exists:categories,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.string' => 'The discount code must be a valid string.',
            'code.max' => 'The discount code must not exceed 30 characters.',
            'code.unique' => 'This discount code already exists.',

            'name_en.required' => 'The English name is required.',
            'name_en.string' => 'The English name must be a valid string.',
            'name_en.max' => 'The English name must not exceed 255 characters.',

            'name_kh.string' => 'The Khmer name must be a valid string.',
            'name_kh.max' => 'The Khmer name must not exceed 255 characters.',

            'type.required' => 'Please select a discount type.',
            'type.in' => 'The discount type must be either percent or fixed.',

            'value.required' => 'The discount value is required.',
            'value.numeric' => 'The discount value must be a valid number.',
            'value.gt' => 'The discount value must be greater than 0.',
            'value.max' => 'The percentage discount cannot exceed 100%.',

            'scope.in' => 'The discount scope must be order, product, or category.',

            'customer_group_id.exists' => 'The selected customer group does not exist or does not belong to your client.',

            'min_order_amount.numeric' => 'The minimum order amount must be a valid number.',
            'min_order_amount.min' => 'The minimum order amount must be at least 0.',

            'max_discount_amount.numeric' => 'The maximum discount amount must be a valid number.',
            'max_discount_amount.min' => 'The maximum discount amount must be at least 0.',

            'starts_at.date' => 'Please enter a valid discount start date.',

            'ends_at.date' => 'Please enter a valid discount end date.',
            'ends_at.after_or_equal' => 'The discount end date must be after or equal to the start date.',

            'usage_limit.integer' => 'The usage limit must be a whole number.',
            'usage_limit.min' => 'The usage limit must be at least 1.',

            'is_active.boolean' => 'The active status must be true or false.',

            'product_ids.required' => 'Please select at least one product for this discount.',
            'product_ids.array' => 'The product IDs must be provided as an array.',
            'product_ids.*.uuid' => 'Each selected product ID must be a valid UUID.',
            'product_ids.*.exists' => 'One or more selected products do not exist.',

            'category_ids.required' => 'Please select at least one category for this discount.',
            'category_ids.array' => 'The category IDs must be provided as an array.',
            'category_ids.*.integer' => 'Each selected category ID must be a valid integer.',
            'category_ids.*.exists' => 'One or more selected categories do not exist.',
        ];
    }
}
