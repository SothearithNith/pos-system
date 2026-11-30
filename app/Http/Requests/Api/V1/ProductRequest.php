<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $product = $this->route('product');
        $clientId = $this->input('client_id', $product?->client_id);

        return [
            'client_id' => [
                $this->isMethod('POST') ? 'required' : 'sometimes',
                'integer',
                'exists:clients,id',
            ],

            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')
                    ->where('client_id', $clientId),
            ],

            'brand_id' => [
                'nullable',
                'integer',
                Rule::exists('brands', 'id')
                    ->where(function ($query) use ($clientId) {
                        $query->whereNull('client_id')
                            ->orWhere('client_id', $clientId);
                    }),
            ],

            'name_en' => [
                $this->isMethod('POST') ? 'required' : 'sometimes',
                'string',
                'max:255',
                Rule::unique('products', 'name_en')
                    ->where('client_id', $clientId)
                    ->ignore($product?->id),
            ],

            'name_kh' => [
                'nullable',
                'string',
                'max:255',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            'base_price' => [
                $this->isMethod('POST') ? 'required' : 'sometimes',
                'numeric',
                'min:0',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'client_id.required' => 'Client is required.',
            'client_id.exists' => 'Selected client does not exist.',
            'category_id.exists' => 'Selected category does not belong to this client.',
            'brand_id.exists' => 'Selected brand is invalid for this client.',
            'name_en.required' => 'English product name is required.',
            'name_en.unique' => 'This product name already exists for this client.',
            'base_price.required' => 'Product base price is required.',
            'image.image' => 'The uploaded file must be an image.',
            'image.max' => 'Image size cannot exceed 5MB.',
        ];
    }
}
