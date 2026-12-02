<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isCreating = $this->isMethod('POST');
        $req = $isCreating ? 'required' : 'sometimes';

        $clientId = $this->user()->client_id;
        $ignoreId = $this->route('customer_group')?->id;

        return [
            'name_en' => [
                $req,
                'string',
                'max:255',
                Rule::unique('customer_groups', 'name_en')
                    ->where('client_id', $clientId)
                    ->ignore($ignoreId),
            ],

            'name_kh' => ['sometimes', 'nullable', 'string', 'max:255'],

            'discount_type' => [
                'sometimes',
                'nullable',
                'required_with:discount_value',
                Rule::in(['percent', 'fixed']),
            ],

            'discount_value' => [
                'sometimes',
                'nullable',
                'numeric',
                'min:0',
                Rule::when(
                    $this->input('discount_type') === 'percent',
                    ['max:100']
                ),
            ],

            'min_total_spent' => [
                'sometimes',
                'nullable',
                'numeric',
                'min:0',
            ],

            'is_default' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name_en.required' => 'The English name is required.',
            'name_en.unique' => 'This customer group name already exists.',
            'name_en.max' => 'The English name must not exceed 255 characters.',

            'name_kh.max' => 'The Khmer name must not exceed 255 characters.',

            'discount_type.required_with' => 'Please select a discount type when entering a discount value.',
            'discount_type.in' => 'The discount type must be either percent or fixed.',

            'discount_value.numeric' => 'The discount value must be a valid number.',
            'discount_value.min' => 'The discount value must be at least 0.',
            'discount_value.max' => 'The percentage discount cannot exceed 100%.',

            'min_total_spent.numeric' => 'The minimum total spent must be a valid number.',
            'min_total_spent.min' => 'The minimum total spent must be at least 0.',

            'is_default.boolean' => 'The default status must be true or false.',
            'is_active.boolean' => 'The active status must be true or false.',
        ];
    }
}
