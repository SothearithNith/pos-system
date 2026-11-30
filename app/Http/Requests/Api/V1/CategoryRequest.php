<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isPost = $this->isMethod('post');

        $category = $this->route('category');

        $clientId = $this->input(
            'client_id',
            $category instanceof Category ? $category->client_id : null
        );

        $parentId = $this->input(
            'parent_id',
            $category instanceof Category ? $category->parent_id : null
        );

        $uniqueName = Rule::unique('categories', 'name_en')
            ->where('client_id', $clientId)
            ->where(function ($query) use ($parentId) {
                if ($parentId) {
                    $query->where('parent_id', $parentId);
                } else {
                    $query->whereNull('parent_id');
                }
            });

        if ($category instanceof Category) {
            $uniqueName->ignore($category->id);
        }

        return [
            'client_id' => [
                $isPost ? 'required' : 'sometimes',
                'integer',
                'exists:clients,id',
            ],

            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')
                    ->where('client_id', $clientId),
                function ($attribute, $value, $fail) use ($category) {
                    if (
                        $category instanceof Category &&
                        (string) $value === (string) $category->id
                    ) {
                        $fail('A category cannot be its own parent.');
                    }

                    if (
                        $category instanceof Category &&
                        $value &&
                        $category->children()->where('id', $value)->exists()
                    ) {
                        $fail('A category cannot be moved under its own child.');
                    }
                },
            ],

            'name_en' => [
                $isPost ? 'required' : 'sometimes',
                'string',
                'max:255',
                $uniqueName,
            ],

            'name_kh' => [
                'nullable',
                'string',
                'max:255',
            ],

            'is_active' => [
                $isPost ? 'required' : 'sometimes',
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'client_id.required' => 'Please select a client.',
            'client_id.exists' => 'The selected client does not exist.',
            'parent_id.exists' => 'The selected parent category does not exist or belongs to another client.',
            'name_en.required' => 'The English category name is required.',
            'name_en.unique' => 'This category name already exists under the selected parent.',
            'is_active.required' => 'The category status is required.',
        ];
    }
}
