<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BrandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isPost = $this->isMethod('post');

        $brand = $this->route('brand');

        $brandId = $brand instanceof Model
            ? $brand->getKey()
            : $brand;

        return [
            'name_en' => [
                $isPost ? 'required' : 'sometimes',
                'string',
                Rule::unique('brands', 'name_en')
                    ->where(function ($query) {
                        $clientId = $this->input('client_id')
                            ?? $this->route('brand')?->client_id;

                        return $clientId === null
                            ? $query->whereNull('client_id')
                            : $query->where('client_id', $clientId);
                    })
                    ->ignore($brandId),
            ],

            'name_kh' => ['nullable', 'string'],

            'logo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            'logo_url' => [
                'nullable',
                'url',
                'max:2048',
            ],

            'remove_logo' => ['sometimes', 'boolean'],

            'client_id' => [
                'nullable',
                'integer',
                'exists:clients,id',
            ],

            'is_active' => [
                $isPost ? 'required' : 'sometimes',
                'boolean',
            ],
        ];
    }
}
