<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // add permission middleware
    }

    protected function prepareForValidation(): void
    {
        // client users are locked to their own client
        if ($this->user()?->client_id) {
            $this->merge(['client_id' => $this->user()->client_id]);
        }

        if ($this->exists('branch_id') && $this->input('branch_id') === '') {
            $this->merge(['branch_id' => null]);
        }
    }

    public function rules(): array
    {
        $location = $this->route('stock_location'); // null on store
        $isUpdate = $location !== null;
        $required = $isUpdate ? 'sometimes' : 'required';

        // the owner never changes after creation
        $clientId = $isUpdate ? $location->client_id : $this->input('client_id');

        $rules = [
            'branch_id' => [
                'nullable',
                'integer',
                Rule::exists('branches', 'id')->where('client_id', $clientId),
            ],
            'name_en'    => [$required, 'string', 'max:255'],
            'name_kh'    => ['nullable', 'string', 'max:255'],
            'code'       => [
                $required,
                'string',
                'max:30',
                'alpha_dash',
                Rule::unique('stock_locations', 'code')
                    ->where('client_id', $clientId)
                    ->ignore($location?->id),
            ],
            'is_default' => ['sometimes', 'boolean'],
            'is_active'  => ['sometimes', 'boolean'],
        ];

        if (! $isUpdate) {
            $rules['client_id'] = ['required', 'integer', Rule::exists('clients', 'id')];
        }

        return $rules;
    }
}
