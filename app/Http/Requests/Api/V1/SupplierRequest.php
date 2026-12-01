<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // permission middleware is on the routes
    }

    protected function prepareForValidation(): void
    {
        // client users are locked to their own client
        if ($this->user()?->client_id) {
            $this->merge(['client_id' => $this->user()->client_id]);
        }
    }

    public function rules(): array
    {
        $supplier = $this->route('supplier');   // bound Supplier on update, null on store
        $isUpdate = $supplier !== null;
        $required = $isUpdate ? 'sometimes' : 'required';

        // the owner never changes after creation
        $clientId = $isUpdate ? $supplier->client_id : $this->input('client_id');

        $rules = [
            'code' => [
                $required,
                'string',
                'max:30',
                'alpha_dash',
                Rule::unique('suppliers', 'code')
                    ->where('client_id', $clientId)
                    ->ignore($supplier?->id),
            ],
            'name_en'        => [$required, 'string', 'max:255'],
            'name_kh'        => ['nullable', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone'          => ['nullable', 'string', 'max:30'],
            'email'          => ['nullable', 'email', 'max:255'],
            'address'        => ['nullable', 'string', 'max:500'],
            'tin_no'         => ['nullable', 'string', 'max:50'],
            'note'           => ['nullable', 'string', 'max:1000'],
            'is_active'      => ['sometimes', 'boolean'],
        ];

        if (! $isUpdate) {
            $rules['client_id'] = ['required', 'integer', Rule::exists('clients', 'id')];
        }

        return $rules;
    }
}
