<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $req      = $this->isMethod('POST') ? 'required' : 'sometimes';
        $clientId = $this->user()->client_id;

        return [
            'location_id' => [
                $req,
                Rule::exists('stock_locations', 'id')
                    ->where('client_id', $clientId),
            ],

            // Stock count is created by stock checks, not manually.
            'reason' => [
                $req,
                Rule::in(['damaged', 'expired', 'lost', 'found', 'other']),
            ],

            'note' => ['nullable', 'string'],

            'items' => [$req, 'array', 'min:1'],

            'items.*.variant_id' => [
                'required',
                'uuid',
                'exists:variants,id',
                'distinct',
            ],

            'items.*.qty_after' => ['required', 'integer', 'min:0'],
            'items.*.unit_cost' => ['nullable', 'numeric', 'min:0'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'location_id.required' => 'Please select a stock location.',
            'location_id.exists' => 'The selected stock location does not exist or does not belong to your client.',

            'reason.required' => 'Please select an adjustment reason.',
            'reason.in' => 'The adjustment reason must be damaged, expired, lost, found, or other.',

            'note.string' => 'The note must be a valid string.',

            'items.required' => 'Please provide at least one stock adjustment item.',
            'items.array' => 'The stock adjustment items must be provided as an array.',
            'items.min' => 'At least one stock adjustment item is required.',

            'items.*.variant_id.required' => 'Please select a product variant for each item.',
            'items.*.variant_id.uuid' => 'Each product variant ID must be a valid UUID.',
            'items.*.variant_id.exists' => 'One or more selected product variants do not exist.',
            'items.*.variant_id.distinct' => 'Duplicate product variants are not allowed in the same adjustment.',

            'items.*.qty_after.required' => 'The adjusted stock quantity is required.',
            'items.*.qty_after.integer' => 'The adjusted stock quantity must be a whole number.',
            'items.*.qty_after.min' => 'The adjusted stock quantity cannot be negative.',

            'items.*.unit_cost.numeric' => 'The unit cost must be a valid number.',
            'items.*.unit_cost.min' => 'The unit cost must be at least 0.',

            'items.*.note.string' => 'The item note must be a valid string.',
            'items.*.note.max' => 'The item note must not exceed 255 characters.',
        ];
    }
}
