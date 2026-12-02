<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockCheckRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $clientId = $this->user()->client_id;

        return [
            // Location cannot change after creation.
            'location_id' => [
                $this->isMethod('POST') ? 'required' : 'prohibited',
                Rule::exists('stock_locations', 'id')
                    ->where('client_id', $clientId),
            ],

            'note' => ['nullable', 'string'],

            // Omit variant_ids to count everything in the location.
            'variant_ids' => ['sometimes', 'array', 'min:1'],

            'variant_ids.*' => [
                'uuid',
                'exists:variants,id',
                'distinct',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'location_id.required' => 'Please select a stock location.',
            'location_id.prohibited' => 'The stock location cannot be changed after creating a stock check.',
            'location_id.exists' => 'The selected stock location does not exist or does not belong to your client.',

            'note.string' => 'The note must be a valid string.',

            'variant_ids.array' => 'The variant IDs must be provided as an array.',
            'variant_ids.min' => 'Please select at least one product variant.',

            'variant_ids.*.uuid' => 'Each product variant ID must be a valid UUID.',
            'variant_ids.*.exists' => 'One or more selected product variants do not exist.',
            'variant_ids.*.distinct' => 'Duplicate product variants are not allowed.',
        ];
    }
}
