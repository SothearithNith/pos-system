<?php

namespace App\Livewire\Forms;

use App\Models\Plan;
use Illuminate\Validation\Rule;
use Livewire\Form;

class PlanForm extends Form
{
    public ?Plan $plan = null;

    public string $name_en = '';
    public string $name_kh = '';
    public string $slug = '';
    public $price_monthly = '';
    public $max_branches = '';   // '' = unlimited
    public $max_users = '';
    public $max_products = '';
    public bool $is_active = true;

    public function fillFrom(Plan $plan): void
    {
        $this->plan = $plan;
        $this->fill([
            'name_en' => $plan->name_en,
            'name_kh' => $plan->name_kh,
            'slug' => $plan->slug,
            'price_monthly' => $plan->price_monthly,
            'max_branches' => $plan->max_branches ?? '',
            'max_users' => $plan->max_users ?? '',
            'max_products' => $plan->max_products ?? '',
            'is_active' => $plan->is_active,
        ]);
    }

    public function rules(): array
    {
        $limit = ['nullable', 'integer', 'min:1', 'max:1000000'];

        return [
            'name_en' => ['required', 'string', 'max:100'],
            'name_kh' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'alpha_dash', 'max:100', Rule::unique('plans', 'slug')->ignore($this->plan?->id)],
            'price_monthly' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'max_branches' => $limit,
            'max_users' => $limit,
            'max_products' => $limit,
            'is_active' => ['boolean'],
        ];
    }

    public function save(): void
    {
        $data = $this->validate();

        foreach (['max_branches', 'max_users', 'max_products'] as $key) {
            $data[$key] = ($data[$key] ?? '') === '' ? null : (int) $data[$key];
        }

        $this->plan ? $this->plan->update($data) : Plan::create($data);
    }
}
