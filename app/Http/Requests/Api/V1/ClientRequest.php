<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isPost = $this->isMethod('post');

        return [
            'name_en' => [
                $isPost ? 'required' : 'sometimes',
                'string',
                Rule::unique('clients', 'name_en')
                    ->ignore($this->route('client')),
            ],

            'name_kh' => ['nullable', 'string'],

            'tin_no' => [
                'nullable',
                'string',
                Rule::unique('clients', 'tin_no')
                    ->ignore($this->route('client')),
            ],

            'contact' => ['nullable', 'string'],
            'address' => ['nullable', 'string'],

            'logo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            'base_currency' => [
                $isPost ? 'required' : 'sometimes',
                'string',
                Rule::in(['USD', 'KHR']),
            ],

            'expired_at' => ['nullable', 'date'],

            'is_active' => [
                $isPost ? 'required' : 'sometimes',
                'boolean',
            ],

            'created_by' => [
                $isPost ? 'required' : 'sometimes',
                'integer',
                'exists:users,id',
            ],
        ];
    }
}
