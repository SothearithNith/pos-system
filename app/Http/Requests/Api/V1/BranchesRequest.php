<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BranchesRequest extends FormRequest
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
                Rule::unique('branches', 'name_en')
                    ->ignore($this->route('branch')),
            ],

            'name_kh' => ['nullable', 'string'],

            'abbreviation' => [
                $isPost ? 'required' : 'sometimes',
                'string',
            ],

            'phone' => ['nullable', 'string'],

            'address' => ['nullable', 'string'],

            'logo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            'client_id' => [
                $isPost ? 'required' : 'sometimes',
                'integer',
                'exists:clients,id',
            ],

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
