<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $req      = $this->isMethod('POST') ? 'required' : 'sometimes';
        $clientId = $this->user()->client_id;
        $ignoreId = $this->route('customer')?->id;

        return [
            'customer_group_id' => ['nullable', Rule::exists('customer_groups', 'id')->where('client_id', $clientId)],
            'name_en' => [$req, 'string', 'max:255'],
            'name_kh' => ['nullable', 'string', 'max:255'],
            'phone' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('customers', 'phone')->where('client_id', $clientId)->ignore($ignoreId)
            ],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'birthday' => ['nullable', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string'],
            'discount_type' => ['nullable', 'required_with:discount_value', Rule::in(['percent', 'fixed'])],
            'discount_value' => [
                'nullable',
                'numeric',
                'min:0',
                Rule::when($this->input('discount_type') === 'percent', ['max:100'])
            ],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_group_id.exists' => 'The selected customer group does not exist or does not belong to your client.',

            'code.string' => 'The customer code must be a valid string.',
            'code.max' => 'The customer code must not exceed 30 characters.',
            'code.unique' => 'This customer code already exists.',

            'name_en.required' => 'The English name is required.',
            'name_en.string' => 'The English name must be a valid string.',
            'name_en.max' => 'The English name must not exceed 255 characters.',

            'name_kh.string' => 'The Khmer name must be a valid string.',
            'name_kh.max' => 'The Khmer name must not exceed 255 characters.',

            'phone.string' => 'The phone number must be a valid string.',
            'phone.max' => 'The phone number must not exceed 30 characters.',
            'phone.unique' => 'This phone number already exists.',

            'email.email' => 'Please enter a valid email address.',
            'email.max' => 'The email address must not exceed 255 characters.',

            'address.string' => 'The address must be a valid string.',
            'address.max' => 'The address must not exceed 255 characters.',

            'birthday.date' => 'Please enter a valid birthday.',
            'birthday.before_or_equal' => 'The birthday cannot be a future date.',

            'note.string' => 'The note must be a valid string.',

            'discount_type.required_with' => 'Please select a discount type when entering a discount value.',
            'discount_type.in' => 'The discount type must be either percent or fixed.',

            'discount_value.numeric' => 'The discount value must be a valid number.',
            'discount_value.min' => 'The discount value must be at least 0.',
            'discount_value.max' => 'The percentage discount cannot exceed 100%.',

            'is_active.boolean' => 'The active status must be true or false.',
        ];
    }
}
