<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentMethodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isPost = $this->isMethod('post');
        $paymentMethod = $this->route('payment_method');

        return [
            'code' => [
                $isPost ? 'required' : 'sometimes',
                'string',
                'max:30',
                Rule::unique('payment_methods', 'code')
                    ->where('client_id', $this->input('client_id'))
                    ->ignore($paymentMethod),
            ],

            'name_en' => [
                $isPost ? 'required' : 'sometimes',
                'string',
                'max:255',
            ],

            'name_kh' => [
                'nullable',
                'string',
                'max:255',
            ],

            'type' => [
                $isPost ? 'required' : 'sometimes',
                'string',
                'max:30',
                Rule::in(['cash', 'bank', 'qr', 'card', 'wallet', 'credit', 'other']),
            ],

            'is_cash' => [
                $isPost ? 'required' : 'sometimes',
                'boolean',
            ],

            'is_default' => [
                $isPost ? 'required' : 'sometimes',
                'boolean',
            ],

            'sort_order' => [
                'sometimes',
                'integer',
                'min:0',
            ],

            'is_active' => [
                $isPost ? 'required' : 'sometimes',
                'boolean',
            ],

            'client_id' => [
                'nullable',
                'integer',
                'exists:clients,id',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Payment method code is required.',
            'code.unique' => 'This payment method code already exists.',
            'name_en.required' => 'Payment method English name is required.',
            'type.required' => 'Payment method type is required.',
            'type.in' => 'Invalid payment method type.',
            'is_cash.required' => 'Cash status is required.',
            'is_default.required' => 'Default status is required.',
            'is_active.required' => 'Active status is required.',
            'client_id.exists' => 'The selected client does not exist.',
        ];
    }
}
