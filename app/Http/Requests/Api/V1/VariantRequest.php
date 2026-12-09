<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class VariantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isCreating = $this->isMethod('POST');
        $variantId = $this->route('variant');

        return [
            'product_id' => [
                $isCreating ? 'required' : 'sometimes',
                'string',
                'exists:products,id',
            ],

            'color_id' => [
                'sometimes',
                'nullable',
                'string',
                'exists:colors,id',
            ],

            'size_id' => [
                'sometimes',
                'nullable',
                'string',
                'exists:sizes,id',
            ],

            'sku' => [
                $isCreating ? 'required' : 'sometimes',
                'string',
                'max:100',
                Rule::unique('variants', 'sku')->ignore($variantId),
            ],

            'barcode' => [
                'sometimes',
                'nullable',
                'string',
                'max:100',
                Rule::unique('variants', 'barcode')->ignore($variantId),
            ],

            'name_en' => [
                $isCreating ? 'required' : 'sometimes',
                'string',
                'max:255',
            ],

            'name_kh' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
            ],

            'price' => [
                $isCreating ? 'required' : 'sometimes',
                'numeric',
                'min:0',
            ],

            'cost_price' => [
                'sometimes',
                'nullable',
                'numeric',
                'min:0',
            ],
            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'product_id.required' => 'Please select a product.',
            'product_id.exists' => 'The selected product does not exist.',

            'color_id.exists' => 'The selected color does not exist.',
            'size_id.exists' => 'The selected size does not exist.',

            'sku.required' => 'The SKU field is required.',
            'sku.unique' => 'This SKU already exists.',
            'sku.max' => 'The SKU must not exceed 100 characters.',

            'barcode.unique' => 'This barcode already exists.',
            'barcode.max' => 'The barcode must not exceed 100 characters.',

            'name_en.required' => 'The English name is required.',
            'name_en.max' => 'The English name must not exceed 255 characters.',
            'name_kh.max' => 'The Khmer name must not exceed 255 characters.',

            'price.required' => 'The selling price is required.',
            'price.numeric' => 'The selling price must be a valid number.',
            'price.min' => 'The selling price must be at least 0.',

            'cost_price.numeric' => 'The cost price must be a valid number.',
            'cost_price.min' => 'The cost price must be at least 0.',

            'is_active.boolean' => 'The active status must be true or false.',
        ];
    }
}
