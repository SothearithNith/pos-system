<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockOpeningRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $clientId = $this->user()->client_id;

        // the client's own suppliers + global ones (client_id NULL, e.g. General Supplier)
        $supplier = Rule::exists('suppliers', 'id')->where(
            fn($q) => $q->where('client_id', $clientId)->orWhereNull('client_id')
        );

        return [
            'location_id'        => ['required', Rule::exists('stock_locations', 'id')->where('client_id', $clientId)],
            'supplier_id'        => ['nullable', $supplier],           // default for all items
            'items'              => ['required', 'array', 'min:1'],
            'items.*.variant_id' => ['required', 'uuid', 'exists:variants,id', 'distinct'],
            'items.*.quantity'   => ['required', 'integer', 'min:1'],
            'items.*.unit_cost'  => ['nullable', 'numeric', 'min:0'],
            'items.*.supplier_id' => ['nullable', $supplier],           // overrides the default for this item
        ];
    }
    public function messages(): array
    {
        return [
            'location_id.required' => 'Please select a stock location.',
            'location_id.exists' => 'The selected stock location does not exist or does not belong to your client.',

            'items.required' => 'Please provide at least one stock item.',
            'items.array' => 'The stock items must be provided as an array.',
            'items.min' => 'At least one stock item is required.',

            'items.*.variant_id.required' => 'Please select a product variant for each item.',
            'items.*.variant_id.uuid' => 'Each product variant ID must be a valid UUID.',
            'items.*.variant_id.exists' => 'One or more selected product variants do not exist.',
            'items.*.variant_id.distinct' => 'Duplicate product variants are not allowed in the same stock opening.',

            'items.*.quantity.required' => 'The quantity is required for each stock item.',
            'items.*.quantity.integer' => 'The quantity must be a whole number.',
            'items.*.quantity.min' => 'The quantity must be at least 1.',

            'items.*.unit_cost.numeric' => 'The unit cost must be a valid number.',
            'items.*.unit_cost.min' => 'The unit cost must be at least 0.',
        ];
    }
}
