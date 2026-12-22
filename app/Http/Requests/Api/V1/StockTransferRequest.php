<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockTransferRequest extends FormRequest
{
    /** only standard products (type 0) can be transferred */
    private const TRANSFERABLE_TYPE = 0;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $req = $this->isMethod('POST') ? 'required' : 'sometimes';
        $clientId = $this->user()->client_id;
        $location = Rule::exists('stock_locations', 'id')->where('client_id', $clientId);

        return [
            'from_location_id' => [$req, $location],
            'to_location_id' => [$req, $location, 'different:from_location_id'],
            'note' => ['nullable', 'string', 'max:1000'],
            'items' => [$req, 'array', 'min:1'],

            // the variant must belong to a standard product (type 0) of this client
            'items.*.variant_id' => [
                'required',
                'uuid',
                'distinct',
                Rule::exists('variants', 'id')->whereIn('product_id', fn($q) => $q
                    ->select('id')
                    ->from('products')
                    ->where('client_id', $clientId)
                    ->where('type', self::TRANSFERABLE_TYPE)),
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:9999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'from_location_id.required' => 'Please select the source stock location.',
            'from_location_id.exists' => 'The selected source location does not exist or does not belong to your client.',
            'to_location_id.required' => 'Please select the destination stock location.',
            'to_location_id.exists' => 'The selected destination location does not exist or does not belong to your client.',
            'to_location_id.different' => 'The destination location must be different from the source location.',
            'note.string' => 'The note must be a valid string.',
            'items.required' => 'Please provide at least one stock transfer item.',
            'items.array' => 'The stock transfer items must be provided as an array.',
            'items.min' => 'At least one stock transfer item is required.',
            'items.*.variant_id.required' => 'Please select a product variant for each item.',
            'items.*.variant_id.uuid' => 'Each product variant ID must be a valid UUID.',
            'items.*.variant_id.exists' => 'One or more selected product variants do not exist or cannot be transferred. Only standard products can be transferred.',
            'items.*.variant_id.distinct' => 'Duplicate product variants are not allowed in the same transfer.',
            'items.*.quantity.required' => 'The transfer quantity is required for each item.',
            'items.*.quantity.integer' => 'The transfer quantity must be a whole number.',
            'items.*.quantity.min' => 'The transfer quantity must be at least 1.',
            'items.*.quantity.max' => 'The transfer quantity is too large.',
        ];
    }
}
