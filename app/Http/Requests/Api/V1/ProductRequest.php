<?php

namespace App\Http\Requests\Api\V1;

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
        $isPost = $this->isMethod('POST');
        $product = $this->route('product');
        $clientId = $this->input('client_id', $product?->client_id ?? $this->user()?->client_id);
        $type = (int) $this->input('type', $product?->type ?? 0);

        return [
            'client_id' => [
                $isPost ? 'required' : 'sometimes',
                'integer',
                'exists:clients,id',
            ],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('client_id', $clientId),
            ],
            'brand_id' => [
                'nullable',
                'integer',
                Rule::exists('brands', 'id')->where(fn($q) => $q->whereNull('client_id')->orWhere('client_id', $clientId)),
            ],
            'type' => ['sometimes', 'integer', Rule::in([0, 1, 2])], // 0=standard, 1=service, 2=combo
            'name_en' => [
                $isPost ? 'required' : 'sometimes',
                'string',
                'max:255',
                Rule::unique('products', 'name_en')->where('client_id', $clientId)->ignore($product?->id),
            ],
            'name_kh' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'image_link' => ['nullable', 'url', 'max:2048'],
            'remove_image' => ['sometimes', 'boolean'],
            'base_price' => [$isPost ? 'required' : 'sometimes', 'numeric', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],

            // Required only when type = 2 (Combo)
            'combo_items' => [Rule::requiredIf($type === 2 && ($isPost || $this->has('type') || $this->has('combo_items'))), 'array', 'min:1'],
            'combo_items.*.variant_id' => ['required_with:combo_items', 'uuid', 'exists:variants,id', 'distinct'],
            'combo_items.*.quantity' => ['required_with:combo_items', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'client_id.required' => 'Client is required.',
            'client_id.exists' => 'Selected client does not exist.',
            'category_id.exists' => 'Selected category does not belong to this client.',
            'brand_id.exists' => 'Selected brand is invalid for this client.',
            'type.in' => 'Product type must be 0 (standard), 1 (service), or 2 (combo).',
            'name_en.required' => 'English product name is required.',
            'name_en.unique' => 'This product name already exists for this client.',
            'base_price.required' => 'Product base price is required.',
            'image.image' => 'The uploaded file must be an image.',
            'image.max' => 'Image size cannot exceed 5MB.',
            'image_link.url' => 'Image link must be a valid URL.',
            'combo_items.required' => 'Combo products must have at least one component item.',
            'combo_items.*.variant_id.exists' => 'One or more selected combo variants do not exist.',
            'combo_items.*.quantity.min' => 'Combo item quantity must be at least 1.',
        ];
    }
}
