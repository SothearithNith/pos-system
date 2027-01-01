<?php

namespace App\Http\Requests\Api\V1;

use App\Support\Rules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $req = $this->isMethod('POST') ? 'required' : 'sometimes';
        $clientId = $this->user()->client_id;

        return [
            'supplier_id' => [$req, Rules::supplier($clientId)],
            'location_id' => [$req, Rule::exists('stock_locations', 'id')->where('client_id', $clientId)],
            'supplier_invoice_no' => ['nullable', 'string', 'max:255'],
            'invoice_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'remove_invoice_file' => ['sometimes', 'boolean'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'exchange_rate' => ['sometimes', 'numeric', 'gt:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string'],
            'items' => [$req, 'array', 'min:1'],
            'items.*.variant_id' => ['required', 'uuid', Rules::variant($clientId), 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],'khr_rate' => ['nullable', 'numeric', 'gt:0'],
            'discount_type' => ['sometimes', 'in:fixed,percent'],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
            'tax_id' => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'supplier_id.required' => 'Please select a supplier.',
            'location_id.required' => 'Please select a stock location.',
            'location_id.exists' => 'The selected stock location is invalid.',

            'supplier_invoice_no.string' => 'The supplier invoice number must be a valid text.',
            'supplier_invoice_no.max' => 'The supplier invoice number may not exceed 255 characters.',

            'invoice_file.file' => 'The invoice attachment must be a valid file.',
            'invoice_file.mimes' => 'The invoice file must be a PDF, JPG, PNG, or WebP.',
            'invoice_file.max' => 'The invoice file may not exceed 10 MB.',

            'currency.string' => 'The currency must be a valid text.',
            'currency.size' => 'The currency must be exactly 3 characters.',

            'exchange_rate.numeric' => 'The exchange rate must be a number.',
            'exchange_rate.gt' => 'The exchange rate must be greater than 0.',

            'discount_amount.numeric' => 'The discount amount must be a number.',
            'discount_amount.min' => 'The discount amount must be at least 0.',

            'tax_amount.numeric' => 'The tax amount must be a number.',
            'tax_amount.min' => 'The tax amount must be at least 0.',

            'note.string' => 'The note must be a valid text.',

            'items.required' => 'Please add at least one purchase item.',
            'items.array' => 'The purchase items must be an array.',
            'items.min' => 'Please add at least one purchase item.',

            'items.*.variant_id.required' => 'Please select a product variant for each item.',
            'items.*.variant_id.uuid' => 'The selected product variant ID must be a valid UUID.',
            'items.*.variant_id.distinct' => 'Each product variant must be unique in the purchase.',

            'items.*.quantity.required' => 'Please enter the quantity for each item.',
            'items.*.quantity.integer' => 'The quantity must be a whole number.',
            'items.*.quantity.min' => 'The quantity must be at least 1.',

            'items.*.unit_cost.required' => 'Please enter the unit cost for each item.',
            'items.*.unit_cost.numeric' => 'The unit cost must be a number.',
            'items.*.unit_cost.min' => 'The unit cost must be at least 0.',

            'items.*.discount_amount.numeric' => 'The item discount must be a number.',
            'items.*.discount_amount.min' => 'The item discount must be at least 0.',
        ];
    }
}
